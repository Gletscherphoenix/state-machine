<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine;

use BackedEnum;
use Gletscherphoenix\StateMachine\AssignmentPolicies\AssignmentPolicy;
use Gletscherphoenix\StateMachine\AssignmentPolicies\DefaultAssignmentPolicy;
use Gletscherphoenix\StateMachine\AssignmentPolicies\RelaxedAssignmentPolicy;
use Gletscherphoenix\StateMachine\AssignmentPolicies\StrictAssignmentPolicy;
use Gletscherphoenix\StateMachine\Concerns\HasStateMachines;
use Gletscherphoenix\StateMachine\Contracts\HasTransitions;
use Gletscherphoenix\StateMachine\Exceptions\DirectAssignmentNotAllowed;
use Gletscherphoenix\StateMachine\Exceptions\ForcedTransitionNotAllowed;
use Gletscherphoenix\StateMachine\Exceptions\StaleStateTransition;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * The logic behind {@see HasStateMachines}, kept out of the model so it adds no private helper methods
 * a model method of the same name could silently replace. A thin facade over the services that do
 * the work: {@see StateMachineResolver}, {@see TransitionChecker}, {@see TransitionJournal},
 * {@see StaleTransitionClaimer}, {@see TransitionAnnouncer} and one {@see AssignmentPolicy} per
 * {@see StateMachineMode}.
 *
 * @internal
 */
final readonly class StateMachineGuard
{
    /**
     * The assignment policy of each {@see StateMachineMode}, keyed by class.
     *
     * @var array<class-string<AssignmentPolicy>, AssignmentPolicy>
     */
    private array $policies;

    public function __construct(
        private StateMachineResolver $resolver,
        private TransitionChecker $checker,
        private TransitionJournal $journal,
        private StaleTransitionClaimer $claimer,
        private TransitionAnnouncer $announcer,
        DefaultAssignmentPolicy $default,
        RelaxedAssignmentPolicy $relaxed,
        StrictAssignmentPolicy $strict,
    ) {
        $this->policies = [
            $default::class => $default,
            $relaxed::class => $relaxed,
            $strict::class => $strict,
        ];
    }

    public static function instance(): self
    {
        return Container::getInstance()->make(self::class);
    }

    /**
     * @return array<string, StateMachineDefinition>
     */
    public function definitionsFor(Model $model): array
    {
        return $this->resolver->definitionsFor($model);
    }

    /**
     * The state machine the state belongs to: the named attribute, or the only one using the state's
     * enum.
     */
    public function resolve(Model $model, BackedEnum $state, ?string $attribute): StateMachineDefinition
    {
        return $this->resolver->resolve($model, $state, $attribute);
    }

    /**
     * The state machine named by the attribute, or the model's only one when no attribute is given.
     */
    public function resolveAttribute(Model $model, ?string $attribute): StateMachineDefinition
    {
        return $this->resolver->resolveAttribute($model, $attribute);
    }

    /**
     * The states the current state may move to right now, in the order of the enum's cases.
     *
     * @return list<HasTransitions>
     */
    public function availableTransitions(Model $model, StateMachineDefinition $definition): array
    {
        $current = $this->currentState($model, $definition);

        return array_values(array_filter(
            $definition->enum::cases(),
            fn (HasTransitions $state): bool => $state !== $current && $definition->allows($current, $state, $model),
        ));
    }

    /**
     * The state a value assigned to the attribute stands for. Unless the write comes from a transition
     * method (already checked), it is checked as the state machine's {@see StateMachineMode} says:
     * against the original state (default), against the current state (relaxed), or refused when it
     * changes the state (strict). A transition that is not allowed goes to the
     * {@see InvalidTransitionReporter} (throws by default).
     *
     * @throws DirectAssignmentNotAllowed when the assignment changes the state of a strict state machine.
     */
    public function assign(Model $model, StateMachineDefinition $definition, mixed $value): ?HasTransitions
    {
        if ((is_int($value) || is_string($value)) && ! $definition->isOfBackingType($value)) {
            throw new InvalidArgumentException('State machine ['.$model::class."::{$definition->attribute}] expects a case of [{$definition->enum}] or its backing value, ".get_debug_type($value).' given. Normalize the input before assigning it.');
        }

        $to = $definition->fromStorage($value);

        if ($this->journal->isWritingChecked($model, $definition)) {
            return $to;
        }

        $this->policies[$definition->mode->policy()]->assign($model, $definition, $to);

        return $to;
    }

    /**
     * Move to a state a transition method has already checked (or forced), bypassing the assignment
     * check, and record the step from the current state.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function move(Model $model, StateMachineDefinition $definition, BackedEnum $state, array $metadata): void
    {
        $from = $this->currentState($model, $definition);

        $this->journal->writeChecked($model, $definition, function () use ($model, $definition, $state): void {
            $model->setAttribute($definition->attribute, $state);
        });

        $this->journal->recordStep($model, $definition, $from, $definition->coerce($state), $metadata);
    }

    /**
     * Allow a forced transition only on state machines that allow it: through their gate ability, or
     * through allowForce without a check. The gate is resolved when it is needed, not injected: this
     * object lives for the whole process (Octane, queue workers), and the gate of the current request
     * or a swapped one must be used.
     *
     * @throws AuthorizationException when the gate ability denies it.
     * @throws ForcedTransitionNotAllowed when the state machine declares neither.
     */
    public function authorizeForce(Model $model, StateMachineDefinition $definition, BackedEnum $to): void
    {
        if ($definition->forceAbility !== null) {
            Container::getInstance()->make(Gate::class)->authorize($definition->forceAbility, [$model, $definition->attribute, $this->currentState($model, $definition), $to]);
        } elseif (! $definition->allowForce) {
            throw ForcedTransitionNotAllowed::for($model, $definition->attribute);
        }
    }

    /**
     * Check a transition against the current state (throws by default when it is not allowed).
     */
    public function checkTransition(Model $model, StateMachineDefinition $definition, BackedEnum $to): void
    {
        $this->checker->guard($model, $definition, $this->currentState($model, $definition), $definition->coerce($to), TransitionSource::Transition);
    }

    public function mayTransition(Model $model, StateMachineDefinition $definition, BackedEnum $to): bool
    {
        return $definition->allows($this->currentState($model, $definition), $definition->coerce($to), $model);
    }

    /**
     * Run the callback without checking transitions, e.g. to create models in a later state from a
     * factory or seeder.
     *
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return TResult
     */
    public function withoutGuards(callable $callback): mixed
    {
        return $this->checker->withoutGuards($callback);
    }

    public function preventStaleTransitions(bool $value): void
    {
        $this->claimer->preventStaleTransitions($value);
    }

    public function preventsStaleTransitions(): bool
    {
        return $this->claimer->preventsStaleTransitions();
    }

    /**
     * With stale transitions prevented, claim each changed state before the update.
     *
     * @throws StaleStateTransition when the stored state changed since the model was loaded.
     */
    public function claimStates(Model $model): void
    {
        $this->claimer->claimStates($model);
    }

    /**
     * Remember that the model is being inserted, so its transitions are announced from no state.
     */
    public function markInserting(Model $model): void
    {
        $this->journal->markInserting($model);
    }

    /**
     * Dispatch the StateTransitioning events of a save. False when a listener cancels the save.
     */
    public function announceUpcoming(Model $model): bool
    {
        return $this->announcer->announceUpcoming($model);
    }

    /**
     * Dispatch the StateTransitioned events of a save.
     */
    public function announce(Model $model): void
    {
        $this->announcer->announce($model);
    }

    public function currentState(Model $model, StateMachineDefinition $definition): ?HasTransitions
    {
        return $this->resolver->currentState($model, $definition);
    }

    public function originalState(Model $model, StateMachineDefinition $definition): ?HasTransitions
    {
        return $this->resolver->originalState($model, $definition);
    }
}

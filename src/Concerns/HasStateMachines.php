<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Concerns;

use BackedEnum;
use Gletscherphoenix\StateMachine\Attributes\IsStateMachine;
use Gletscherphoenix\StateMachine\Casts\StateMachineCast;
use Gletscherphoenix\StateMachine\Contracts\HasTransitions;
use Gletscherphoenix\StateMachine\Exceptions\ForcedTransitionNotAllowed;
use Gletscherphoenix\StateMachine\StateMachineGuard;
use Gletscherphoenix\StateMachine\TransitionMethod;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;
use TypeError;

/**
 * Guards the attributes declared with {@see IsStateMachine}: they only move along the transitions
 * their enum allows. Direct assignments (including fill() and update()) are checked by
 * {@see StateMachineCast} when they are made, as the state machine's
 * {@see \Gletscherphoenix\StateMachine\StateMachineMode} says: by default against the original value,
 * so several assignments before a save cannot chain transitions; relaxed against the current value;
 * strict not at all, since a strict state machine refuses assignments that change its state.
 * {@see self::transitionTo()} checks against the current value, so chained calls may pass through
 * intermediate states before one save.
 *
 * New models start in the initial state; an unset state (null) may only move to it. Keeping the
 * state is always allowed.
 * The logic lives in {@see StateMachineGuard}; this trait only adds the public API and the hooks.
 *
 * @phpstan-require-extends Model
 */
trait HasStateMachines
{
    /**
     * Name the state machine in the method instead of passing its attribute:
     * transitionPaymentStatusTo($state) is transitionTo($state, 'payment_status'), and the same holds
     * for tryTransition…To(), forceTransition…To() and mayTransition…To(). The arguments are checked by
     * PHP as for a closure with the method's signature. Any other call goes on to Eloquent.
     *
     * @param  string  $method
     * @param  array<array-key, mixed>  $parameters
     */
    public function __call($method, $parameters): mixed
    {
        foreach (StateMachineGuard::instance()->definitionsFor($this) as $definition) {
            foreach ($definition->magicMethods() as $magicMethod => $transitionMethod) {
                if (strcasecmp($magicMethod, $method) !== 0) {
                    continue;
                }

                $attribute = $definition->attribute;

                /*
                 * A closure with the signature of the magic method takes the arguments, so PHP checks
                 * them (types, missing and unknown named arguments) as for a real method.
                 */
                return call_user_func_array(match ($transitionMethod) {
                    TransitionMethod::Transition => fn (BackedEnum $state, array $metadata = []): self => $this->transitionTo($state, $attribute, self::magicMetadata($method, $metadata)),
                    TransitionMethod::TryTransition => fn (BackedEnum $state, array $metadata = []): bool => $this->tryTransitionTo($state, $attribute, self::magicMetadata($method, $metadata)),
                    TransitionMethod::ForceTransition => fn (BackedEnum $state, array $metadata = []): self => $this->forceTransitionTo($state, $attribute, self::magicMetadata($method, $metadata)),
                    TransitionMethod::MayTransition => fn (BackedEnum $state): bool => $this->mayTransitionTo($state, $attribute),
                }, $parameters);
            }
        }

        return parent::__call($method, $parameters);
    }

    public static function bootHasStateMachines(): void
    {
        static::saving(fn (self $model): ?bool => StateMachineGuard::instance()->announceUpcoming($model) ? null : false);

        static::creating(function (self $model): void {
            StateMachineGuard::instance()->markInserting($model);
        });

        static::updating(function (self $model): void {
            StateMachineGuard::instance()->claimStates($model);
        });

        static::saved(function (self $model): void {
            StateMachineGuard::instance()->announce($model);
        });
    }

    /**
     * Move the state machine to the given state, checked against its current value. A transition that
     * is not allowed throws {@see \Gletscherphoenix\StateMachine\Exceptions\InvalidStateTransition}, unless
     * configured otherwise through {@see \Gletscherphoenix\StateMachine\StateMachine}.
     *
     * @param  string|null  $attribute  Needed only when several state machines of the model use the state's enum.
     * @param  array<string, mixed>  $metadata  Passed on to the events of this step (reason, causer, ...).
     */
    public function transitionTo(BackedEnum $state, ?string $attribute = null, array $metadata = []): static
    {
        $guard = StateMachineGuard::instance();
        $definition = $guard->resolve($this, $state, $attribute);

        $guard->checkTransition($this, $definition, $state);
        $guard->move($this, $definition, $state, $metadata);

        return $this;
    }

    /**
     * Move the state machine to the given state if that transition is allowed; never throws or logs.
     *
     * @param  array<string, mixed>  $metadata  Passed on to the events of this step (reason, causer, ...).
     */
    public function tryTransitionTo(BackedEnum $state, ?string $attribute = null, array $metadata = []): bool
    {
        $guard = StateMachineGuard::instance();
        $definition = $guard->resolve($this, $state, $attribute);

        if (! $guard->mayTransition($this, $definition, $state)) {
            return false;
        }

        $guard->move($this, $definition, $state, $metadata);

        return true;
    }

    /**
     * Move the state machine to the given state without checking the allowed transitions. Only for
     * state machines that allow it: through the gate ability the {@see IsStateMachine} declares (throws
     * an authorization exception when it denies), or through allowForce without a check.
     *
     * @param  array<string, mixed>  $metadata  Passed on to the events of this step (reason, causer, ...).
     *
     * @throws ForcedTransitionNotAllowed when the state machine declares neither.
     */
    public function forceTransitionTo(BackedEnum $state, ?string $attribute = null, array $metadata = []): static
    {
        $guard = StateMachineGuard::instance();
        $definition = $guard->resolve($this, $state, $attribute);

        $guard->authorizeForce($this, $definition, $state);
        $guard->move($this, $definition, $state, $metadata);

        return $this;
    }

    /**
     * Whether the state machine may move from its current value to the given state.
     */
    public function mayTransitionTo(BackedEnum $state, ?string $attribute = null): bool
    {
        $guard = StateMachineGuard::instance();

        return $guard->mayTransition($this, $guard->resolve($this, $state, $attribute), $state);
    }

    /**
     * The states the state machine may move to from its current value, e.g. for buttons or a select box.
     *
     * @param  string|null  $attribute  Needed only when the model has several state machines.
     * @return list<HasTransitions>
     */
    public function availableTransitions(?string $attribute = null): array
    {
        $guard = StateMachineGuard::instance();

        return $guard->availableTransitions($this, $guard->resolveAttribute($this, $attribute));
    }

    /**
     * Cast the attributes of the declared state machines through {@see StateMachineCast}, which casts
     * them to their enum and checks every assignment, and start new models in the initial states. An
     * explicit cast on such an attribute would replace it and switch the guard off, so it is rejected.
     */
    public function initializeHasStateMachines(): void
    {
        $explicitCasts = [...$this->casts, ...$this->casts()];
        $casts = [];

        foreach (StateMachineGuard::instance()->definitionsFor($this) as $definition) {
            if (isset($explicitCasts[$definition->attribute])) {
                throw new LogicException('['.static::class."::{$definition->attribute}] is a state machine and must not be cast in \$casts or casts(); it is cast to [{$definition->enum}] automatically.");
            }

            $casts[$definition->attribute] = StateMachineCast::class;

            if (! isset($this->attributes[$definition->attribute])) {
                $this->attributes[$definition->attribute] = $definition->initial->value;
            } elseif ($this->attributes[$definition->attribute] instanceof BackedEnum) {
                $this->attributes[$definition->attribute] = $this->attributes[$definition->attribute]->value;
            }
        }

        $this->mergeCasts($casts);
    }

    /**
     * Scope to models whose state machine is in the given state.
     *
     * @param  Builder<static>  $query
     * @param  string|null  $attribute  Needed only when several state machines of the model use the state's enum.
     */
    #[Scope]
    protected function whereState(Builder $query, BackedEnum $state, ?string $attribute = null): void
    {
        $this->whereInStates($query, [$state], $attribute);
    }

    /**
     * Scope to models whose state machine is in one of the given states.
     *
     * @param  Builder<static>  $query
     * @param  list<BackedEnum>  $states
     * @param  string|null  $attribute  Needed only when several state machines of the model use the states' enum.
     */
    #[Scope]
    protected function whereInStates(Builder $query, array $states, ?string $attribute = null): void
    {
        $guard = StateMachineGuard::instance();
        $definition = $states === [] ? $guard->resolveAttribute($this, $attribute) : $guard->resolve($this, $states[0], $attribute);

        foreach ($states as $state) {
            $guard->resolve($this, $state, $definition->attribute);
        }

        $query->whereIn($query->qualifyColumn($definition->attribute), array_map(fn (BackedEnum $state): int|string => $state->value, $states));
    }

    /**
     * The metadata passed to a magic transition method, which must have string keys like the
     * metadata of the method it calls.
     *
     * @param  array<array-key, mixed>  $metadata
     * @return array<string, mixed>
     *
     * @throws TypeError when a key is no string.
     */
    private static function magicMetadata(string $method, array $metadata): array
    {
        $checked = [];

        foreach ($metadata as $key => $value) {
            if (! is_string($key)) {
                throw new TypeError(static::class."::{$method}(): Argument #2 (\$metadata) must have string keys, int given");
            }

            $checked[$key] = $value;
        }

        return $checked;
    }
}

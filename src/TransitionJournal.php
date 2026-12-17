<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine;

use Closure;
use Gletscherphoenix\StateMachine\Contracts\HasTransitions;
use Illuminate\Database\Eloquent\Model;
use WeakMap;

/**
 * Records the steps each state machine of a model takes between two saves, with their metadata, and
 * works out the steps a save persists.
 *
 * @internal
 */
final class TransitionJournal
{
    /**
     * The moves per model and attribute since the last save. Only trusted while they still lead from
     * the original to the current state (a quiet save or a refresh leaves them behind).
     *
     * @var WeakMap<Model, array<string, list<TransitionStep>>>
     */
    private WeakMap $steps;

    /**
     * Models being inserted by the current save: their transitions start from no state.
     *
     * @var WeakMap<Model, true>
     */
    private WeakMap $inserting;

    /**
     * Writes in progress from transition methods, keyed by model object id and attribute.
     *
     * @var array<string, true>
     */
    private array $checkedWrites = [];

    public function __construct(
        private readonly StateMachineResolver $resolver,
    ) {
        $this->steps = new WeakMap();
        $this->inserting = new WeakMap();
    }

    /**
     * Run a write a transition method has already checked, so the assignment it causes is not
     * checked again.
     *
     * @param  Closure(): void  $write
     */
    public function writeChecked(Model $model, StateMachineDefinition $definition, Closure $write): void
    {
        $writeKey = $this->writeKey($model, $definition);
        $this->checkedWrites[$writeKey] = true;

        try {
            $write();
        } finally {
            unset($this->checkedWrites[$writeKey]);
        }
    }

    /**
     * Whether the attribute is being written by {@see self::writeChecked()}.
     */
    public function isWritingChecked(Model $model, StateMachineDefinition $definition): bool
    {
        return isset($this->checkedWrites[$this->writeKey($model, $definition)]);
    }

    /**
     * Append a step, continuing the recorded steps while they lead to its starting state.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function recordStep(Model $model, StateMachineDefinition $definition, ?HasTransitions $from, ?HasTransitions $to, array $metadata = []): void
    {
        if ($from === $to) {
            return;
        }

        $steps = $this->steps[$model][$definition->attribute] ?? [];
        $lastStep = $steps === [] ? null : $steps[array_key_last($steps)];

        $this->replaceSteps($model, $definition, [
            ...$lastStep?->to === $from ? $steps : [],
            new TransitionStep($from, $to, $metadata),
        ]);
    }

    /**
     * @param  list<TransitionStep>  $steps
     */
    public function replaceSteps(Model $model, StateMachineDefinition $definition, array $steps): void
    {
        $this->steps[$model] = [...$this->steps[$model] ?? [], $definition->attribute => $steps];
    }

    /**
     * Remember that the model is being inserted, so its transitions are announced from no state.
     */
    public function markInserting(Model $model): void
    {
        $this->inserting[$model] = true;
    }

    public function isInserting(Model $model): bool
    {
        return isset($this->inserting[$model]);
    }

    /**
     * The steps a save persists: the recorded moves if they still lead from the original to the current
     * state, otherwise a single step between both. An insert starts from no state.
     *
     * @return list<TransitionStep>
     */
    public function persistedSteps(Model $model, StateMachineDefinition $definition, bool $inserted): array
    {
        if (! $inserted && ! $model->isDirty($definition->attribute)) {
            return [];
        }

        $original = $this->resolver->originalState($model, $definition);
        $current = $this->resolver->currentState($model, $definition);
        $recorded = $this->steps[$model][$definition->attribute] ?? [];

        $steps = match (true) {
            $original === $current => [],
            $recorded !== [] && $recorded[0]->from === $original && $recorded[array_key_last($recorded)]->to === $current => $recorded,
            default => [new TransitionStep($original, $current)],
        };

        return $inserted && $original instanceof HasTransitions ? [new TransitionStep(null, $original), ...$steps] : $steps;
    }

    /**
     * Forget the steps of a saved model.
     */
    public function forget(Model $model): void
    {
        unset($this->steps[$model], $this->inserting[$model]);
    }

    private function writeKey(Model $model, StateMachineDefinition $definition): string
    {
        return spl_object_id($model).':'.$definition->attribute;
    }
}

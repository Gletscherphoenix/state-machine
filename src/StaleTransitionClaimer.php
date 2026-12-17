<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine;

use Gletscherphoenix\StateMachine\Exceptions\StaleStateTransition;
use Illuminate\Database\Eloquent\Model;

/**
 * Refuses transitions whose stored state changed since the model was loaded, when switched on with
 * {@see StateMachine::preventStaleTransitions()}.
 *
 * @internal
 */
final class StaleTransitionClaimer
{
    private bool $preventsStaleTransitions = false;

    public function __construct(
        private readonly StateMachineResolver $resolver,
    ) {
    }

    public function preventStaleTransitions(bool $value): void
    {
        $this->preventsStaleTransitions = $value;
    }

    public function preventsStaleTransitions(): bool
    {
        return $this->preventsStaleTransitions;
    }

    /**
     * With stale transitions prevented, claim each changed state before the update: a conditional
     * update that only matches while the stored state is still the original one. Concurrent saves
     * from the same state are serialized by the database; all but the first fail.
     *
     * @throws StaleStateTransition when the stored state changed since the model was loaded.
     */
    public function claimStates(Model $model): void
    {
        if (! $this->preventsStaleTransitions) {
            return;
        }

        foreach ($this->resolver->definitionsFor($model) as $definition) {
            if (! $model->isDirty($definition->attribute)) {
                continue;
            }

            $original = $model->getRawOriginal($definition->attribute);
            $query = $model->newModelQuery()->whereKey($model->getOriginal($model->getKeyName()))->toBase();
            $query = $original === null ? $query->whereNull($definition->attribute) : $query->where($definition->attribute, $original);

            if ($query->update([$definition->attribute => $model->getAttributes()[$definition->attribute]]) === 0) {
                throw new StaleStateTransition($model, $definition->attribute, $this->resolver->originalState($model, $definition), $this->resolver->currentState($model, $definition));
            }
        }
    }
}

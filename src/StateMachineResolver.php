<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine;

use BackedEnum;
use Gletscherphoenix\StateMachine\Contracts\HasTransitions;
use Gletscherphoenix\StateMachine\Exceptions\UnknownStateMachine;
use Illuminate\Database\Eloquent\MissingAttributeException;
use Illuminate\Database\Eloquent\Model;

/**
 * Finds the state machine a call is about and reads its current and original state from the model.
 *
 * @internal
 */
final readonly class StateMachineResolver
{
    public function __construct(
        private DefinitionRegistry $registry,
    ) {
    }

    /**
     * @return array<string, StateMachineDefinition>
     */
    public function definitionsFor(Model $model): array
    {
        return $this->registry->definitionsFor($model::class);
    }

    /**
     * The state machine the state belongs to: the named attribute, or the only one using the state's
     * enum.
     */
    public function resolve(Model $model, BackedEnum $state, ?string $attribute): StateMachineDefinition
    {
        if ($attribute !== null) {
            $definition = $this->resolveAttribute($model, $attribute);

            return $state instanceof $definition->enum ? $definition : throw UnknownStateMachine::forState($model::class, $state, $attribute);
        }

        $matching = array_values(array_filter($this->definitionsFor($model), fn (StateMachineDefinition $definition): bool => $state instanceof $definition->enum));

        return match (count($matching)) {
            0 => throw UnknownStateMachine::forState($model::class, $state),
            1 => $matching[0],
            default => throw UnknownStateMachine::ambiguous($model::class, $state),
        };
    }

    /**
     * The state machine named by the attribute, or the model's only one when no attribute is given.
     */
    public function resolveAttribute(Model $model, ?string $attribute): StateMachineDefinition
    {
        $definitions = $this->definitionsFor($model);

        if ($attribute !== null) {
            return $definitions[$attribute] ?? throw UnknownStateMachine::forAttribute($model::class, $attribute);
        }

        return count($definitions) === 1 ? reset($definitions) : throw UnknownStateMachine::attributeRequired($model::class);
    }

    public function currentState(Model $model, StateMachineDefinition $definition): ?HasTransitions
    {
        $this->ensureLoaded($model, $definition);

        return $definition->coerce($model->getAttribute($definition->attribute));
    }

    public function originalState(Model $model, StateMachineDefinition $definition): ?HasTransitions
    {
        $this->ensureLoaded($model, $definition);

        return $definition->fromStorage($model->getRawOriginal($definition->attribute));
    }

    /**
     * A saved model loaded without the state machine attribute (a partial select) has no state to check
     * against; treating it as unset would let any transition through.
     */
    private function ensureLoaded(Model $model, StateMachineDefinition $definition): void
    {
        if ($model->exists && ! array_key_exists($definition->attribute, $model->getRawOriginal())) {
            throw new MissingAttributeException($model, $definition->attribute);
        }
    }
}

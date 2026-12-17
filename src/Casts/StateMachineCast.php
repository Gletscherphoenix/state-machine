<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Casts;

use Gletscherphoenix\StateMachine\Concerns\HasStateMachines;
use Gletscherphoenix\StateMachine\Contracts\HasTransitions;
use Gletscherphoenix\StateMachine\StateMachineDefinition;
use Gletscherphoenix\StateMachine\StateMachineGuard;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Casts a state machine attribute to its enum and checks every assignment on the way in. Registered
 * by {@see HasStateMachines} for each declared state machine, so models need no setAttribute() override.
 *
 * The guard relies on Eloquent details that are not documented; tests/Feature/EloquentAssumptionsTest
 * covers each of them:
 * - with $withoutObjectCaching, Eloquent does not call set() again for a state it has read,
 * - the model constructor syncs the original values after initializeTraits(), so a new model has
 *   its initial state as original,
 * - every attribute write (property, setAttribute(), array access, fill(), forceFill()) goes through
 *   setClassCastableAttribute() and so through set(),
 * - getRawOriginal() holds exactly the columns the model was loaded with.
 *
 * @implements CastsAttributes<HasTransitions|null, mixed>
 */
final class StateMachineCast implements CastsAttributes
{
    /**
     * Enum instances must not be cached: Eloquent would call set() again for cached objects.
     */
    public bool $withoutObjectCaching = true;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?HasTransitions
    {
        return $this->definition($model, $key)->fromStorage($value);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, int|string|null>
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        $state = StateMachineGuard::instance()->assign($model, $this->definition($model, $key), $value);

        return [$key => $state?->value];
    }

    private function definition(Model $model, string $key): StateMachineDefinition
    {
        return StateMachineGuard::instance()->resolveAttribute($model, $key);
    }
}

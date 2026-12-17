<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Exceptions;

use BackedEnum;
use InvalidArgumentException;

/**
 * A transition named an attribute or state that matches no (or more than one) state machine of the model.
 */
final class UnknownStateMachine extends InvalidArgumentException
{
    /**
     * @param  class-string  $modelClass
     */
    public static function forAttribute(string $modelClass, string $attribute): self
    {
        return new self("[{$modelClass}::{$attribute}] is not a state machine.");
    }

    /**
     * @param  class-string  $modelClass
     */
    public static function forState(string $modelClass, BackedEnum $state, ?string $attribute = null): self
    {
        $target = $attribute === null ? $modelClass : "{$modelClass}::{$attribute}";

        return new self('State ['.$state::class."::{$state->name}] belongs to no state machine of [{$target}].");
    }

    /**
     * @param  class-string  $modelClass
     */
    public static function ambiguous(string $modelClass, BackedEnum $state): self
    {
        return new self("[{$modelClass}] has more than one state machine for [".$state::class.']. Pass the attribute.');
    }

    /**
     * @param  class-string  $modelClass
     */
    public static function attributeRequired(string $modelClass): self
    {
        return new self("[{$modelClass}] has more than one state machine. Pass the attribute.");
    }
}

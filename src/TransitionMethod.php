<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine;

use Gletscherphoenix\StateMachine\Concerns\HasStateMachines;
use Illuminate\Support\Str;

/**
 * A transition method of {@see HasStateMachines} that has a magic variant per state machine, e.g.
 * transitionStatusTo() for transitionTo() on the `status` attribute. Its value is the method name.
 *
 * @internal
 */
enum TransitionMethod: string
{
    case Transition = 'transitionTo';
    case TryTransition = 'tryTransitionTo';
    case ForceTransition = 'forceTransitionTo';
    case MayTransition = 'mayTransitionTo';

    /**
     * The magic method for the attribute: the attribute in StudlyCase before the trailing "To".
     */
    public function magicMethodName(string $attribute): string
    {
        return mb_substr($this->value, 0, -2).Str::studly($attribute).'To';
    }

    /**
     * The return type of the method, as written in a docblock.
     */
    public function returnType(): string
    {
        return match ($this) {
            self::Transition, self::ForceTransition => 'static',
            self::TryTransition, self::MayTransition => 'bool',
        };
    }

    /**
     * Whether the method takes metadata after the state.
     */
    public function takesMetadata(): bool
    {
        return $this !== self::MayTransition;
    }
}

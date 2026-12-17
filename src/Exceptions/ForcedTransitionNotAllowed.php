<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Exceptions;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * A forced transition was requested for a state machine that declares neither a force ability nor allowForce.
 */
final class ForcedTransitionNotAllowed extends LogicException
{
    public static function for(Model $model, string $attribute): self
    {
        return new self('['.$model::class."::{$attribute}] does not allow forced transitions. Declare forceAbility or allowForce: true on #[IsStateMachine].");
    }
}

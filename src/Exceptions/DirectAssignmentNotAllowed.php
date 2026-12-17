<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Exceptions;

use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * A direct assignment tried to change the state of a strict state machine, whose state only changes
 * through the transition methods.
 */
final class DirectAssignmentNotAllowed extends LogicException
{
    public static function for(Model $model, string $attribute, ?BackedEnum $to): self
    {
        $state = $to instanceof BackedEnum ? "[{$to->value}]" : '[null]';

        return new self('['.$model::class."::{$attribute}] is a strict state machine and cannot be assigned {$state} directly. Use transitionTo() or the other transition methods instead.");
    }
}

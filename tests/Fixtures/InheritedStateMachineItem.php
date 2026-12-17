<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Tests\Fixtures;

use Gletscherphoenix\StateMachine\Tests\Fixtures\Factories\InheritedStateMachineItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Declares nothing itself: the `status` state machine comes from the parent.
 */
final class InheritedStateMachineItem extends BaseStateMachineItem
{
    /** @use HasFactory<InheritedStateMachineItemFactory> */
    use HasFactory;

    protected static function newFactory(): InheritedStateMachineItemFactory
    {
        return InheritedStateMachineItemFactory::new();
    }
}

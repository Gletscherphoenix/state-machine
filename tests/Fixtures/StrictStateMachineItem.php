<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Tests\Fixtures;

use Gletscherphoenix\StateMachine\Attributes\IsStateMachine;
use Gletscherphoenix\StateMachine\Concerns\HasStateMachines;
use Gletscherphoenix\StateMachine\StateMachineMode;
use Gletscherphoenix\StateMachine\Tests\Fixtures\Factories\StrictStateMachineItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A strict state machine that allows forced transitions without a gate ability.
 *
 * @property-read ModerationState|null $status
 * @property-write ModerationState|string|null $status
 */
#[IsStateMachine(ModerationState::class, 'status', initial: ModerationState::None, allowForce: true, mode: StateMachineMode::Strict)]
final class StrictStateMachineItem extends Model
{
    /** @use HasFactory<StrictStateMachineItemFactory> */
    use HasFactory;
    use HasStateMachines;

    protected $table = 'state_machine_items';

    protected $guarded = [];

    protected static function newFactory(): StrictStateMachineItemFactory
    {
        return StrictStateMachineItemFactory::new();
    }
}

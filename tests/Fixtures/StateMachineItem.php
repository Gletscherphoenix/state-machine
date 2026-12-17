<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Tests\Fixtures;

use Gletscherphoenix\StateMachine\Attributes\IsStateMachine;
use Gletscherphoenix\StateMachine\Concerns\HasStateMachines;
use Gletscherphoenix\StateMachine\Tests\Fixtures\Factories\StateMachineItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Allows forced transitions without a gate ability.
 *
 * @property-read ModerationState|null $status
 * @property-write ModerationState|string|null $status
 */
#[IsStateMachine(ModerationState::class, 'status', initial: ModerationState::None, allowForce: true)]
final class StateMachineItem extends Model
{
    /** @use HasFactory<StateMachineItemFactory> */
    use HasFactory;
    use HasStateMachines;

    protected $table = 'state_machine_items';

    protected $guarded = [];

    protected static function newFactory(): StateMachineItemFactory
    {
        return StateMachineItemFactory::new();
    }
}

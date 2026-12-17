<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Tests\Fixtures;

use Gletscherphoenix\StateMachine\Attributes\IsStateMachine;
use Gletscherphoenix\StateMachine\Concerns\HasStateMachines;
use Illuminate\Database\Eloquent\Model;

/**
 * Parent model whose state machine its subclasses inherit.
 *
 * @property ModerationState|null $status
 */
#[IsStateMachine(ModerationState::class, 'status', initial: ModerationState::None)]
abstract class BaseStateMachineItem extends Model
{
    use HasStateMachines;

    protected $table = 'state_machine_items';

    protected $guarded = [];
}

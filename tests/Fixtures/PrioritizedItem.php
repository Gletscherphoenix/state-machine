<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Tests\Fixtures;

use Gletscherphoenix\StateMachine\Attributes\IsStateMachine;
use Gletscherphoenix\StateMachine\Concerns\HasStateMachines;
use Gletscherphoenix\StateMachine\Tests\Fixtures\Factories\PrioritizedItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * State machine on an int-backed enum.
 *
 * @property-read Priority|null $priority
 * @property-write Priority|int|string|null $priority
 */
#[IsStateMachine(Priority::class, 'priority', initial: Priority::Low)]
final class PrioritizedItem extends Model
{
    /** @use HasFactory<PrioritizedItemFactory> */
    use HasFactory;
    use HasStateMachines;

    protected $table = 'state_machine_items';

    protected $guarded = [];

    protected static function newFactory(): PrioritizedItemFactory
    {
        return PrioritizedItemFactory::new();
    }
}

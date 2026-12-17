<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Tests\Fixtures;

use Gletscherphoenix\StateMachine\Attributes\IsStateMachine;
use Gletscherphoenix\StateMachine\Concerns\HasStateMachines;
use Gletscherphoenix\StateMachine\Tests\Fixtures\Factories\DualStateMachineItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Two state machines on the same enum, starting in the defaults of $attributes; forcing the review
 * status needs the `forceReviewStatus` ability.
 *
 * @property ModerationState|null $status
 * @property ModerationState|null $review_status
 *
 * @method $this transitionStatusTo(ModerationState $state, array<string, mixed> $metadata = [])
 * @method bool tryTransitionStatusTo(ModerationState $state, array<string, mixed> $metadata = [])
 * @method $this forceTransitionStatusTo(ModerationState $state, array<string, mixed> $metadata = [])
 * @method bool mayTransitionStatusTo(ModerationState $state)
 * @method $this transitionReviewStatusTo(ModerationState $state, array<string, mixed> $metadata = [])
 * @method bool tryTransitionReviewStatusTo(ModerationState $state, array<string, mixed> $metadata = [])
 * @method $this forceTransitionReviewStatusTo(ModerationState $state, array<string, mixed> $metadata = [])
 * @method bool mayTransitionReviewStatusTo(ModerationState $state)
 */
#[IsStateMachine(ModerationState::class, 'status')]
#[IsStateMachine(ModerationState::class, 'review_status', forceAbility: 'forceReviewStatus')]
final class DualStateMachineItem extends Model
{
    /** @use HasFactory<DualStateMachineItemFactory> */
    use HasFactory;
    use HasStateMachines;

    protected $table = 'state_machine_items';

    /**
     * The initial states, declared as defaults instead of on the attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ModerationState::None,
        'review_status' => 'none',
    ];

    protected $guarded = [];

    protected static function newFactory(): DualStateMachineItemFactory
    {
        return DualStateMachineItemFactory::new();
    }
}

<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Tests\Fixtures;

use Gletscherphoenix\StateMachine\Attributes\IsStateMachine;

/**
 * Redeclares the parent's `status` state machine (another initial state, a force ability) and adds `review_status`.
 */
#[IsStateMachine(ModerationState::class, 'status', initial: ModerationState::PendingReview, forceAbility: 'forceRedeclaredStatus')]
#[IsStateMachine(ModerationState::class, 'review_status', initial: ModerationState::None)]
final class RedeclaredStateMachineItem extends BaseStateMachineItem
{
}

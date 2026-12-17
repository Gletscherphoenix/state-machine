<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;

/**
 * Transitions {@see ModerationState} allows, as [from, to].
 */
dataset('allowed transitions', [
    'none to pending review' => [ModerationState::None, ModerationState::PendingReview],
    'pending review to approved' => [ModerationState::PendingReview, ModerationState::Approved],
    'pending review to rejected' => [ModerationState::PendingReview, ModerationState::Rejected],
    'keeping the state' => [ModerationState::Approved, ModerationState::Approved],
    'unset to the initial state' => [null, ModerationState::None],
]);

/**
 * Transitions {@see ModerationState} forbids, as [from, to].
 */
dataset('forbidden transitions', [
    'none to approved' => [ModerationState::None, ModerationState::Approved],
    'none to rejected' => [ModerationState::None, ModerationState::Rejected],
    'approved to rejected' => [ModerationState::Approved, ModerationState::Rejected],
    'rejected to pending review' => [ModerationState::Rejected, ModerationState::PendingReview],
    'unset to a later state' => [null, ModerationState::Approved],
]);

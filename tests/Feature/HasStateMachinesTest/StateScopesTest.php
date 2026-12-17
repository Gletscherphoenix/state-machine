<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Exceptions\UnknownStateMachine;
use Gletscherphoenix\StateMachine\Tests\Fixtures\DualStateMachineItem;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\Priority;
use Gletscherphoenix\StateMachine\Tests\Fixtures\StateMachineItem;

it('scopes to models in a state', function (): void {
    StateMachineItem::factory()->create();
    $pending = StateMachineItem::factory()->inState(ModerationState::PendingReview)->create();

    expect(StateMachineItem::query()->whereState(ModerationState::PendingReview)->pluck('id')->all())->toBe([$pending->id]);
});

it('scopes to models in one of several states', function (): void {
    StateMachineItem::factory()->create();
    $approved = StateMachineItem::factory()->inState(ModerationState::Approved)->create();
    $rejected = StateMachineItem::factory()->inState(ModerationState::Rejected)->create();

    expect(StateMachineItem::query()->whereInStates([ModerationState::Approved, ModerationState::Rejected])->orderBy('id')->pluck('id')->all())
        ->toBe([$approved->id, $rejected->id])
        ->and(StateMachineItem::query()->whereInStates([])->count())->toBe(0);
});

it('scopes the named state machine when several share the enum', function (): void {
    $item = DualStateMachineItem::factory()->create();
    $item->transitionTo(ModerationState::PendingReview, 'review_status')->save();

    expect(DualStateMachineItem::query()->whereState(ModerationState::PendingReview, 'review_status')->count())->toBe(1)
        ->and(DualStateMachineItem::query()->whereState(ModerationState::PendingReview, 'status')->count())->toBe(0)
        ->and(fn (): int => DualStateMachineItem::query()->whereState(ModerationState::PendingReview)->count())->toThrow(UnknownStateMachine::class);
});

it('rejects states of another enum', function (): void {
    expect(fn (): int => StateMachineItem::query()->whereInStates([ModerationState::None, Priority::Low])->count())->toThrow(UnknownStateMachine::class);
});

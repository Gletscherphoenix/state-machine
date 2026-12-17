<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Exceptions\UnknownStateMachine;
use Gletscherphoenix\StateMachine\Tests\Fixtures\DualStateMachineItem;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\PrioritizedItem;
use Gletscherphoenix\StateMachine\Tests\Fixtures\Priority;
use Gletscherphoenix\StateMachine\Tests\Fixtures\StateMachineItem;

it('lists the states the current state may move to', function (?ModerationState $current, array $available): void {
    $item = StateMachineItem::factory()->inState($current)->create();

    expect($item->availableTransitions())->toBe($available);
})->with([
    'initial state' => [ModerationState::None, [ModerationState::PendingReview]],
    'two targets' => [ModerationState::PendingReview, [ModerationState::Approved, ModerationState::Rejected]],
    'final state' => [ModerationState::Approved, []],
    'unset' => [null, [ModerationState::None]],
]);

it('leaves out states the enum guard denies', function (): void {
    $item = PrioritizedItem::factory()->create(['priority' => Priority::Normal]);

    expect($item->availableTransitions())->toBe([]);
});

it('requires the attribute when the model has several state machines', function (): void {
    $item = DualStateMachineItem::factory()->create();

    expect(fn (): array => $item->availableTransitions())->toThrow(UnknownStateMachine::class)
        ->and($item->availableTransitions('review_status'))->toBe([ModerationState::PendingReview]);
});

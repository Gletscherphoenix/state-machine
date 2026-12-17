<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Exceptions\StaleStateTransition;
use Gletscherphoenix\StateMachine\StateMachine;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\StateMachineItem;

/**
 * The same item loaded twice, as two concurrent requests would; the first one moves it to pending review.
 *
 * @return array{StateMachineItem, StateMachineItem}
 */
function concurrentlyLoadedItem(): array
{
    $item = StateMachineItem::factory()->inState(ModerationState::PendingReview)->create();
    $first = StateMachineItem::query()->findOrFail($item->id);
    $second = StateMachineItem::query()->findOrFail($item->id);

    $first->transitionTo(ModerationState::Approved)->save();

    return [$first, $second];
}

it('reports whether stale transitions are prevented', function (): void {
    expect(StateMachine::preventsStaleTransitions())->toBeFalse();

    StateMachine::preventStaleTransitions();

    expect(StateMachine::preventsStaleTransitions())->toBeTrue();

    StateMachine::preventStaleTransitions(false);

    expect(StateMachine::preventsStaleTransitions())->toBeFalse();
});

it('lets the last write win by default', function (): void {
    [, $second] = concurrentlyLoadedItem();

    $second->transitionTo(ModerationState::Rejected)->save();

    expect($second->fresh()?->status)->toBe(ModerationState::Rejected);
});

it('refuses to save a transition from a state that changed in the database', function (): void {
    StateMachine::preventStaleTransitions();
    [$first, $second] = concurrentlyLoadedItem();

    expect(fn (): bool => $second->transitionTo(ModerationState::Rejected)->save())->toThrow(StaleStateTransition::class)
        ->and($first->fresh()?->status)->toBe(ModerationState::Approved);
});

it('saves transitions from the stored state', function (): void {
    StateMachine::preventStaleTransitions();
    $item = StateMachineItem::factory()->create();

    $item->transitionTo(ModerationState::PendingReview)->save();
    $item->transitionTo(ModerationState::Approved)->save();

    expect($item->fresh()?->status)->toBe(ModerationState::Approved);
});

it('claims states that are unset in the database', function (): void {
    StateMachine::preventStaleTransitions();
    $item = StateMachineItem::factory()->inState(null)->create();

    $item->transitionTo(ModerationState::None)->save();

    expect($item->fresh()?->status)->toBe(ModerationState::None);
});

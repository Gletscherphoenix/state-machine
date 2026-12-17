<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Exceptions\DirectAssignmentNotAllowed;
use Gletscherphoenix\StateMachine\Exceptions\InvalidStateTransition;
use Gletscherphoenix\StateMachine\StateMachine;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\StrictStateMachineItem;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

it('refuses a direct assignment that changes the state, allowed or not', function (?ModerationState $from, ModerationState $to): void {
    $item = StrictStateMachineItem::factory()->inState($from)->create();

    expect(fn (): ModerationState => $item->status = $to)->toThrow(DirectAssignmentNotAllowed::class)
        ->and($item->status)->toBe($from)
        ->and($item->isDirty())->toBeFalse();
})->with([
    'none to pending review' => [ModerationState::None, ModerationState::PendingReview],
    'pending review to approved' => [ModerationState::PendingReview, ModerationState::Approved],
    'none to approved' => [ModerationState::None, ModerationState::Approved],
    'unset to a later state' => [null, ModerationState::Approved],
]);

it('refuses state changes through fill(), update() and create()', function (): void {
    $item = StrictStateMachineItem::factory()->create();

    expect(fn (): StrictStateMachineItem => $item->fill(['status' => ModerationState::PendingReview]))->toThrow(DirectAssignmentNotAllowed::class)
        ->and(fn (): bool => $item->update(['status' => 'pending_review']))->toThrow(DirectAssignmentNotAllowed::class)
        ->and(fn (): StrictStateMachineItem => StrictStateMachineItem::factory()->create(['status' => ModerationState::PendingReview]))->toThrow(DirectAssignmentNotAllowed::class);
    assertDatabaseCount('state_machine_items', 1);
    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'status' => 'none']);
});

it('refuses state changes regardless of lenient mode and the custom handler', function (): void {
    StateMachine::preventInvalidTransitions(false);
    StateMachine::handleInvalidTransitionUsing(function (): void {
    });
    $item = StrictStateMachineItem::factory()->create();

    expect(fn (): ModerationState => $item->status = ModerationState::PendingReview)->toThrow(DirectAssignmentNotAllowed::class);
});

it('lets assignments through that keep the current state', function (): void {
    $item = StrictStateMachineItem::factory()->create(['status' => ModerationState::None]);

    $item->transitionTo(ModerationState::PendingReview);
    $item->update(['status' => 'pending_review', 'review_status' => 'none']);

    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'status' => 'pending_review', 'review_status' => 'none']);
});

it('lets the initial state be set on a model without a state', function (): void {
    $item = StrictStateMachineItem::factory()->inState(null)->create();

    expect(fn (): ModerationState => $item->status = ModerationState::PendingReview)->toThrow(DirectAssignmentNotAllowed::class);

    $item->status = ModerationState::None;
    $item->save();

    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'status' => 'none']);
});

it('changes the state through the transition methods', function (): void {
    $item = StrictStateMachineItem::factory()->create();

    $item->transitionTo(ModerationState::PendingReview)->save();

    expect(fn (): StrictStateMachineItem => $item->transitionTo(ModerationState::None))->toThrow(InvalidStateTransition::class)
        ->and($item->tryTransitionTo(ModerationState::Approved))->toBeTrue();

    $item->forceTransitionTo(ModerationState::Rejected)->save();

    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'status' => 'rejected']);
});

it('lets assignments through without guards', function (ModerationState $state): void {
    $item = StrictStateMachineItem::factory()->inState($state)->create();

    StateMachine::withoutGuards(function () use ($item): void {
        $item->status = ModerationState::None;
    });
    $item->save();

    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'status' => 'none']);
})->with(ModerationState::cases());

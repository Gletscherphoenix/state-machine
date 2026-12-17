<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Events\StateTransitioning;
use Gletscherphoenix\StateMachine\Exceptions\InvalidStateTransition;
use Gletscherphoenix\StateMachine\Exceptions\UnknownStateMachine;
use Gletscherphoenix\StateMachine\Tests\Fixtures\DualStateMachineItem;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\Priority;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;

it('transitions the state machine the method names', function (): void {
    $item = DualStateMachineItem::factory()->create();

    $item->transitionReviewStatusTo(ModerationState::PendingReview)->save();

    expect($item->fresh()?->review_status)->toBe(ModerationState::PendingReview)
        ->and($item->fresh()?->status)->toBe(ModerationState::None);
});

it('matches the method name case-insensitively', function (string $method): void {
    $item = DualStateMachineItem::factory()->create();

    $item->{$method}(ModerationState::PendingReview);

    expect($item->status)->toBe(ModerationState::PendingReview)
        ->and($item->review_status)->toBe(ModerationState::None);
})->with(['TRANSITIONSTATUSTO', 'transitionstatusto']);

it('throws on a forbidden transition', function (): void {
    $item = DualStateMachineItem::factory()->create();

    expect(fn () => $item->transitionStatusTo(ModerationState::Approved))->toThrow(InvalidStateTransition::class)
        ->and($item->status)->toBe(ModerationState::None);
});

it('tries a transition and reports whether it moved', function (): void {
    $item = DualStateMachineItem::factory()->create();

    expect($item->tryTransitionReviewStatusTo(ModerationState::Approved))->toBeFalse()
        ->and($item->tryTransitionReviewStatusTo(ModerationState::PendingReview))->toBeTrue()
        ->and($item->review_status)->toBe(ModerationState::PendingReview)
        ->and($item->status)->toBe(ModerationState::None);
});

it('checks a transition of the state machine the method names', function (): void {
    $item = DualStateMachineItem::factory()->create();
    $item->transitionReviewStatusTo(ModerationState::PendingReview);

    expect($item->mayTransitionReviewStatusTo(ModerationState::Approved))->toBeTrue()
        ->and($item->mayTransitionStatusTo(ModerationState::Approved))->toBeFalse();
});

it('forces a transition through the force ability of the state machine the method names', function (): void {
    Gate::define('forceReviewStatus', fn (?Authenticatable $user): bool => true);
    $item = DualStateMachineItem::factory()->create();

    $item->forceTransitionReviewStatusTo(ModerationState::Approved);

    expect($item->review_status)->toBe(ModerationState::Approved);
});

it('passes positional and named metadata on to the events', function (): void {
    $item = DualStateMachineItem::factory()->create();
    $metadata = [];
    Event::listen(function (StateTransitioning $event) use (&$metadata): void {
        $metadata[] = $event->metadata;
    });

    $item->transitionStatusTo(ModerationState::PendingReview, ['by' => 'author'])
        ->transitionStatusTo(ModerationState::Approved, metadata: ['by' => 'moderator'])
        ->save();

    expect($metadata)->toBe([['by' => 'author'], ['by' => 'moderator']]);
});

it('rejects a state of another enum', function (string $method): void {
    $item = DualStateMachineItem::factory()->create();

    expect(fn () => $item->{$method}(Priority::High))->toThrow(UnknownStateMachine::class);
})->with(['transitionStatusTo', 'tryTransitionStatusTo', 'forceTransitionReviewStatusTo', 'mayTransitionStatusTo']);

it('rejects arguments that are no state or metadata', function (array $arguments, string $exception, string $message): void {
    $item = DualStateMachineItem::factory()->create();

    expect(fn () => $item->__call('transitionStatusTo', $arguments))->toThrow($exception, $message);
})->with([
    'no state' => [[], ArgumentCountError::class, 'Too few arguments'],
    'raw value' => [['pending_review'], TypeError::class, 'Argument #1 ($state) must be of type BackedEnum, string given'],
    'no array' => [[ModerationState::PendingReview, 'reason'], TypeError::class, 'Argument #2 ($metadata) must be of type array, string given'],
    'list' => [[ModerationState::PendingReview, ['reason']], TypeError::class, 'Argument #2 ($metadata) must have string keys, int given'],
    'unknown named argument' => [['state' => ModerationState::PendingReview, 'metadta' => []], Error::class, 'Unknown named parameter $metadta'],
]);

it('leaves other calls to Eloquent', function (string $method): void {
    $item = DualStateMachineItem::factory()->create();

    expect($item->whereKey($item->getKey())->exists())->toBeTrue()
        ->and(fn () => $item->{$method}(ModerationState::PendingReview))->toThrow(BadMethodCallException::class);
})->with(['transitionPriorityTo', 'transitionStatus', 'statusTransitionTo']);

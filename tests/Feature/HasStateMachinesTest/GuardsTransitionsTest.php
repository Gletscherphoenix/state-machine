<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Exceptions\InvalidStateTransition;
use Gletscherphoenix\StateMachine\Rules\AllowedTransition;
use Gletscherphoenix\StateMachine\Tests\Fixtures\PrioritizedItem;
use Gletscherphoenix\StateMachine\Tests\Fixtures\Priority;
use Illuminate\Support\Facades\Validator;

it('allows a listed transition only when the enum guard accepts the model', function (?string $reviewStatus, bool $isAllowed): void {
    $item = PrioritizedItem::factory()->create(['priority' => Priority::Normal, 'review_status' => $reviewStatus]);

    expect($item->mayTransitionTo(Priority::High))->toBe($isAllowed)
        ->and(Validator::make(['priority' => 3], ['priority' => [new AllowedTransition($item, 'priority')]])->passes())->toBe($isAllowed);
})->with([
    'approved' => ['approved', true],
    'not approved' => ['pending_review', false],
    'no review' => [null, false],
]);

it('rejects transitions and assignments the enum guard denies', function (): void {
    $item = PrioritizedItem::factory()->create(['priority' => Priority::Normal]);

    expect(fn (): PrioritizedItem => $item->transitionTo(Priority::High))->toThrow(InvalidStateTransition::class)
        ->and(fn (): Priority => $item->priority = Priority::High)->toThrow(InvalidStateTransition::class);
});

it('does not ask the enum guard for transitions the enum does not list', function (): void {
    $item = PrioritizedItem::factory()->create(['review_status' => 'approved']);

    expect($item->mayTransitionTo(Priority::High))->toBeFalse();
});

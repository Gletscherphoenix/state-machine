<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Events\StateTransitioned;
use Gletscherphoenix\StateMachine\Events\StateTransitioning;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\StateMachineItem;
use Illuminate\Support\Facades\Event;

it('announces each upcoming step before the save', function (): void {
    $item = StateMachineItem::factory()->create();
    $upcoming = [];
    Event::listen(function (StateTransitioning $event) use (&$upcoming): void {
        $upcoming[] = [$event->from, $event->to, $event->metadata, $event->model->fresh()?->getAttribute('status')];
    });

    $item->transitionTo(ModerationState::PendingReview, metadata: ['by' => 'author'])->transitionTo(ModerationState::Approved)->save();

    expect($upcoming)->toBe([
        [ModerationState::None, ModerationState::PendingReview, ['by' => 'author'], ModerationState::None],
        [ModerationState::PendingReview, ModerationState::Approved, [], ModerationState::None],
    ]);
});

it('cancels the save when a listener returns false', function (): void {
    $item = StateMachineItem::factory()->create();
    Event::listen(fn (StateTransitioning $event): ?bool => $event->to === ModerationState::Approved ? false : null);
    $transitioned = [];
    Event::listen(function (StateTransitioned $event) use (&$transitioned): void {
        $transitioned[] = $event->to;
    });

    $saved = $item->transitionTo(ModerationState::PendingReview)->transitionTo(ModerationState::Approved)->save();

    expect($saved)->toBeFalse()
        ->and($item->fresh()?->status)->toBe(ModerationState::None)
        ->and($transitioned)->toBe([]);
});

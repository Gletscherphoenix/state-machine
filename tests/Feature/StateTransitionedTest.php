<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Events\StateTransitioned;
use Gletscherphoenix\StateMachine\StateMachine;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\StateMachineItem;
use Illuminate\Contracts\Database\ModelIdentifier;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

it('serializes the model as an identifier and restores it fresh for queued listeners', function (): void {
    $item = StateMachineItem::factory()->create();
    $event = new StateTransitioned($item, 'status', null, ModerationState::None, false, ['reason' => 'test']);

    $serialized = serialize($event);
    $item->transitionTo(ModerationState::PendingReview)->save();
    $restored = unserialize($serialized);

    if (! $restored instanceof StateTransitioned) {
        throw new UnexpectedValueException('The event did not survive serialization.');
    }

    expect($serialized)->toContain(ModelIdentifier::class)
        ->and($restored->model->is($item))->toBeTrue()
        ->and($restored->model->getAttribute('status'))->toBe(ModerationState::PendingReview)
        ->and($restored->to)->toBe(ModerationState::None)
        ->and($restored->metadata)->toBe(['reason' => 'test']);
});

it('dispatches through an event dispatcher faked after the package was first used', function (): void {
    $item = StateMachineItem::factory()->create();
    Event::fake([StateTransitioned::class]);

    $item->transitionTo(ModerationState::PendingReview)->save();

    Event::assertDispatched(fn (StateTransitioned $event): bool => $event->to === ModerationState::PendingReview);
});

it('logs through a logger swapped after the package was first used', function (): void {
    StateMachine::preventInvalidTransitions(false);
    $item = StateMachineItem::factory()->create();
    $log = Log::spy();

    $item->transitionTo(ModerationState::Approved);

    $log->shouldHaveReceived('warning')->once();
});

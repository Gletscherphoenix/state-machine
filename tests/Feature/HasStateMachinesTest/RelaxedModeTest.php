<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Events\StateTransitioned;
use Gletscherphoenix\StateMachine\Exceptions\InvalidStateTransition;
use Gletscherphoenix\StateMachine\StateMachine;
use Gletscherphoenix\StateMachine\TransitionSource;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\RelaxedStateMachineItem;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

use function Pest\Laravel\assertDatabaseHas;

it('saves an allowed transition assigned directly', function (?ModerationState $from, ModerationState $to): void {
    $item = RelaxedStateMachineItem::factory()->inState($from)->create();

    $item->status = $to;
    $item->save();

    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'status' => $to->value]);
})->with('allowed transitions');

it('throws on a forbidden direct assignment and keeps the state', function (?ModerationState $from, ModerationState $to): void {
    $item = RelaxedStateMachineItem::factory()->inState($from)->create();

    expect(fn (): ModerationState => $item->status = $to)->toThrow(InvalidStateTransition::class)
        ->and($item->status)->toBe($from)
        ->and($item->isDirty())->toBeFalse();
})->with('forbidden transitions');

it('chains direct assignments before one save', function (): void {
    $item = RelaxedStateMachineItem::factory()->create();

    $item->setAttribute('status', ModerationState::PendingReview);
    $item->status = ModerationState::Approved;
    $item->save();

    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'status' => 'approved']);
});

it('chains assignments through update()', function (): void {
    $item = RelaxedStateMachineItem::factory()->create();

    $item->transitionTo(ModerationState::PendingReview);
    $item->update(['status' => ModerationState::Approved]);

    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'status' => 'approved']);
});

it('checks a direct assignment after a transition against the current state', function (): void {
    $item = RelaxedStateMachineItem::factory()->create();

    $item->transitionTo(ModerationState::PendingReview);

    expect(fn (): ModerationState => $item->status = ModerationState::None)->toThrow(InvalidStateTransition::class)
        ->and($item->status)->toBe(ModerationState::PendingReview);
});

it('reports a forbidden assignment as an assignment', function (): void {
    $sources = [];
    StateMachine::handleInvalidTransitionUsing(function (InvalidStateTransition $exception) use (&$sources): void {
        $sources[] = [$exception->from, $exception->to, $exception->source];
    });
    $item = RelaxedStateMachineItem::factory()->create();

    $item->setAttribute('status', ModerationState::PendingReview);
    $item->status = ModerationState::None;

    expect($sources)->toBe([[ModerationState::PendingReview, ModerationState::None, TransitionSource::Assignment]]);
});

it('dispatches one event per assigned step', function (): void {
    Event::fake([StateTransitioned::class]);
    $item = RelaxedStateMachineItem::factory()->create();
    $steps = [];

    $item->status = ModerationState::PendingReview;
    $item->transitionTo(ModerationState::Approved, metadata: ['reason' => 'test']);
    $item->save();

    Event::assertDispatched(function (StateTransitioned $event) use (&$steps): bool {
        $steps[] = [$event->from, $event->to, $event->forced, $event->metadata];

        return true;
    });

    expect(array_slice($steps, -2))->toBe([
        [ModerationState::None, ModerationState::PendingReview, false, []],
        [ModerationState::PendingReview, ModerationState::Approved, false, ['reason' => 'test']],
    ]);
});

it('logs and allows forbidden assignments when they are not prevented', function (): void {
    StateMachine::preventInvalidTransitions(false);
    $log = Log::spy();
    $item = RelaxedStateMachineItem::factory()->create();

    $item->status = ModerationState::Approved;
    $item->save();

    $log->shouldHaveReceived('warning')->once();
    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'status' => 'approved']);
});

it('forces transitions only through forceTransitionTo()', function (): void {
    $item = RelaxedStateMachineItem::factory()->create();

    $item->forceTransitionTo(ModerationState::Approved)->save();

    expect(fn (): ModerationState => $item->status = ModerationState::Rejected)->toThrow(InvalidStateTransition::class);
    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'status' => 'approved']);
});

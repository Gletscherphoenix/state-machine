<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Exceptions\InvalidStateTransition;
use Gletscherphoenix\StateMachine\Exceptions\UnknownStateMachine;
use Gletscherphoenix\StateMachine\StateMachine;
use Gletscherphoenix\StateMachine\Tests\Fixtures\DualStateMachineItem;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\StateMachineItem;
use Gletscherphoenix\StateMachine\TransitionSource;
use Illuminate\Support\Facades\Log;

use function Pest\Laravel\assertDatabaseHas;

it('saves an allowed transition', function (?ModerationState $from, ModerationState $to): void {
    $item = StateMachineItem::factory()->inState($from)->create();

    $item->transitionTo($to)->save();

    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'status' => $to->value]);
})->with('allowed transitions');

it('throws on a forbidden transition and keeps the state', function (?ModerationState $from, ModerationState $to): void {
    $item = StateMachineItem::factory()->inState($from)->create();

    expect(fn (): StateMachineItem => $item->transitionTo($to))->toThrow(InvalidStateTransition::class)
        ->and($item->status)->toBe($from);
})->with('forbidden transitions');

it('chains transitions before one save', function (): void {
    $item = StateMachineItem::factory()->create();

    $item->transitionTo(ModerationState::PendingReview)->transitionTo(ModerationState::Approved)->save();

    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'status' => 'approved']);
});

it('rejects an attribute that is no state machine', function (): void {
    $item = StateMachineItem::factory()->create();

    expect(fn (): StateMachineItem => $item->transitionTo(ModerationState::PendingReview, 'name'))->toThrow(UnknownStateMachine::class);
});

it('requires the attribute when several state machines share the enum', function (): void {
    $item = DualStateMachineItem::factory()->create();

    expect(fn () => $item->transitionTo(ModerationState::PendingReview))->toThrow(UnknownStateMachine::class);

    $item->transitionTo(ModerationState::PendingReview, 'review_status')->save();

    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'status' => 'none', 'review_status' => 'pending_review']);
});

it('logs and allows forbidden transitions when they are not prevented', function (): void {
    StateMachine::preventInvalidTransitions(false);
    $log = Log::spy();
    $item = StateMachineItem::factory()->create();

    $item->transitionTo(ModerationState::Approved)->save();
    $item->status = ModerationState::None;
    $item->save();

    $log->shouldHaveReceived('warning')->twice();
    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'status' => 'none']);
});

it('calls the custom handler instead of throwing', function (): void {
    $violations = [];
    StateMachine::handleInvalidTransitionUsing(function (InvalidStateTransition $exception) use (&$violations): void {
        $violations[] = [$exception->attribute, $exception->from, $exception->to];
    });
    $item = StateMachineItem::factory()->create();

    $item->transitionTo(ModerationState::Approved);

    expect($violations)->toBe([['status', ModerationState::None, ModerationState::Approved]]);
});

it('starts every test with invalid transitions prevented and no custom handler', function (): void {
    expect(StateMachine::preventsInvalidTransitions())->toBeTrue()
        ->and(fn (): StateMachineItem => StateMachineItem::factory()->create()->transitionTo(ModerationState::Approved))
        ->toThrow(InvalidStateTransition::class);
});

it('logs the transition context in lenient mode', function (): void {
    StateMachine::preventInvalidTransitions(false);
    $log = Log::spy();
    $item = StateMachineItem::factory()->create();

    $item->transitionTo(ModerationState::Approved);

    $log->shouldHaveReceived('warning')->once()->with(
        'Transition of ['.StateMachineItem::class.'::status] from [none] to [approved] is not allowed.',
        ['model' => StateMachineItem::class, 'key' => $item->id, 'attribute' => 'status', 'from' => 'none', 'to' => 'approved', 'source' => 'transition'],
    );
});

it('tells the handler whether an assignment or a transition method was rejected', function (): void {
    $sources = [];
    StateMachine::handleInvalidTransitionUsing(function (InvalidStateTransition $exception) use (&$sources): void {
        $sources[] = $exception->source;
    });
    $item = StateMachineItem::factory()->create();

    $item->transitionTo(ModerationState::Approved);
    $item->status = ModerationState::Rejected;

    expect($sources)->toBe([TransitionSource::Transition, TransitionSource::Assignment]);
});

it('puts the source into the exception context', function (): void {
    $item = StateMachineItem::factory()->create();
    $exception = null;

    try {
        $item->setAttribute('status', ModerationState::Approved);
    } catch (InvalidStateTransition $caught) {
        $exception = $caught;
    }

    expect($exception?->source)->toBe(TransitionSource::Assignment)
        ->and($exception?->context())->toMatchArray(['source' => 'assignment']);
});

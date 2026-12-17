<?php

declare(strict_types=1);

use BackedEnum;
use Gletscherphoenix\StateMachine\Events\StateTransitioned;
use Gletscherphoenix\StateMachine\StateMachine;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\StateMachineItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

it('dispatches the persisted transitions after saving', function (): void {
    Event::fake([StateTransitioned::class]);
    $item = StateMachineItem::factory()->create();

    $item->transitionTo(ModerationState::PendingReview);
    Event::assertDispatchedTimes(StateTransitioned::class, 1);
    $item->save();

    Event::assertDispatched(fn (StateTransitioned $event): bool => $event->model === $item
        && $event->attribute === 'status'
        && $event->from === ModerationState::None
        && $event->to === ModerationState::PendingReview
        && ! $event->forced);
    Event::assertDispatchedTimes(StateTransitioned::class, 2);
});

it('marks forced transitions in the dispatched event', function (): void {
    Event::fake([StateTransitioned::class]);
    $item = StateMachineItem::factory()->create();

    $item->forceTransitionTo(ModerationState::Approved)->save();

    Event::assertDispatched(fn (StateTransitioned $event): bool => $event->from === ModerationState::None
        && $event->to === ModerationState::Approved
        && $event->forced);
});

/**
 * The StateTransitioned events dispatched while the callback runs, as [from, to, forced, metadata].
 *
 * @return list<array{?BackedEnum, ?BackedEnum, bool, array<string, mixed>}>
 */
function transitionsDuring(callable $callback): array
{
    $transitions = [];
    Event::listen(function (StateTransitioned $event) use (&$transitions): void {
        $transitions[] = [$event->from, $event->to, $event->forced, $event->metadata];
    });

    $callback();

    return $transitions;
}

it('dispatches one event per chained transition, none of them forced', function (): void {
    $item = StateMachineItem::factory()->create();

    expect(transitionsDuring(fn (): bool => $item->transitionTo(ModerationState::PendingReview, metadata: ['reason' => 'submitted'])
        ->transitionTo(ModerationState::Approved, metadata: ['reason' => 'looks good'])
        ->save()))->toBe([
            [ModerationState::None, ModerationState::PendingReview, false, ['reason' => 'submitted']],
            [ModerationState::PendingReview, ModerationState::Approved, false, ['reason' => 'looks good']],
        ]);
});

it('marks only the forced step of a chain as forced', function (): void {
    $item = StateMachineItem::factory()->inState(ModerationState::PendingReview)->create();

    expect(transitionsDuring(fn (): bool => $item->forceTransitionTo(ModerationState::None)
        ->transitionTo(ModerationState::PendingReview)
        ->transitionTo(ModerationState::Rejected)
        ->save()))->toBe([
            [ModerationState::PendingReview, ModerationState::None, true, []],
            [ModerationState::None, ModerationState::PendingReview, false, []],
            [ModerationState::PendingReview, ModerationState::Rejected, false, []],
        ]);
});

it('does not report a stale forced step after a quiet save', function (): void {
    $item = StateMachineItem::factory()->inState(ModerationState::PendingReview)->create();
    $item->forceTransitionTo(ModerationState::None)->saveQuietly();

    expect(transitionsDuring(fn (): bool => $item->transitionTo(ModerationState::PendingReview)->save()))
        ->toBe([[ModerationState::None, ModerationState::PendingReview, false, []]]);
});

it('dispatches the creation from no state', function (): void {
    expect(transitionsDuring(fn (): StateMachineItem => StateMachine::withoutGuards(
        fn (): StateMachineItem => StateMachineItem::factory()->createOne(['status' => ModerationState::Approved]),
    )))->toBe([
        [null, ModerationState::None, false, []],
        [ModerationState::None, ModerationState::Approved, true, []],
    ]);
});

it('drops the forced flag when a direct assignment replaces the forced state', function (): void {
    Event::fake([StateTransitioned::class]);
    $item = StateMachineItem::factory()->create();

    $item->forceTransitionTo(ModerationState::Approved);
    $item->status = ModerationState::PendingReview;
    $item->save();

    Event::assertDispatched(fn (StateTransitioned $event): bool => $event->from === ModerationState::None
        && $event->to === ModerationState::PendingReview
        && ! $event->forced);
});

it('dispatches no transition for a failed save', function (): void {
    $item = StateMachineItem::factory()->create();
    Event::fake([StateTransitioned::class]);

    Event::listen('eloquent.saving: '.StateMachineItem::class, fn (): bool => false);

    $item->status = ModerationState::PendingReview;

    expect($item->save())->toBeFalse();

    Event::assertNotDispatched(StateTransitioned::class);
});

it('dispatches transitions saved inside a database transaction only after the commit', function (): void {
    $item = StateMachineItem::factory()->create();
    $dispatched = [];
    Event::listen(function (StateTransitioned $event) use (&$dispatched): void {
        $dispatched[] = $event->to;
    });

    DB::transaction(function () use ($item, &$dispatched): void {
        $item->transitionTo(ModerationState::PendingReview)->save();

        expect($dispatched)->toBe([]);
    });

    expect($dispatched)->toBe([ModerationState::PendingReview]);
});

it('dispatches nothing for transitions rolled back with their transaction', function (): void {
    $item = StateMachineItem::factory()->create();
    $dispatched = [];
    Event::listen(function (StateTransitioned $event) use (&$dispatched): void {
        $dispatched[] = $event->to;
    });

    expect(fn () => DB::transaction(function () use ($item): never {
        $item->transitionTo(ModerationState::PendingReview)->save();

        throw new RuntimeException('rollback');
    }))->toThrow(RuntimeException::class)
        ->and($dispatched)->toBe([]);
});

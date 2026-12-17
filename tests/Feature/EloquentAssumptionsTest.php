<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Casts\StateMachineCast;
use Gletscherphoenix\StateMachine\Exceptions\InvalidStateTransition;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\StateMachineItem;

/*
 * The guard relies on Eloquent behavior that is not documented. Each test names one assumption, so a
 * framework change that breaks it fails here first, see StateMachineCast.
 */

it('relies on Eloquent not calling set() again for read states (withoutObjectCaching)', function (): void {
    $item = StateMachineItem::factory()->create();
    $item->transitionTo(ModerationState::PendingReview)->transitionTo(ModerationState::Approved);

    expect($item->status)->toBe(ModerationState::Approved)
        ->and((new StateMachineCast())->withoutObjectCaching)->toBeTrue();

    $item->save();

    expect($item->fresh()?->status)->toBe(ModerationState::Approved);
});

it('relies on new models having the initial state as their original (syncOriginal() after initializeTraits())', function (): void {
    $item = StateMachineItem::factory()->make();

    expect($item->getRawOriginal('status'))->toBe(ModerationState::None->value)
        ->and($item->isDirty('status'))->toBeFalse();
});

it('relies on every attribute write going through the cast (setClassCastableAttribute())', function (Closure $write): void {
    $item = StateMachineItem::factory()->create();

    expect(fn () => $write($item))->toThrow(InvalidStateTransition::class);
})->with([
    'property' => [function (StateMachineItem $item): void {
        $item->status = ModerationState::Approved;
    }],
    'setAttribute()' => [function (StateMachineItem $item): void {
        $item->setAttribute('status', ModerationState::Approved);
    }],
    'array access' => [function (StateMachineItem $item): void {
        $item['status'] = ModerationState::Approved;
    }],
    'fill()' => [fn (StateMachineItem $item): StateMachineItem => $item->fill(['status' => ModerationState::Approved])],
    'forceFill()' => [fn (StateMachineItem $item): StateMachineItem => $item->forceFill(['status' => ModerationState::Approved])],
]);

it('relies on getRawOriginal() holding exactly the loaded columns', function (): void {
    $item = StateMachineItem::factory()->inState(ModerationState::PendingReview)->create();

    expect(StateMachineItem::query()->findOrFail($item->id)->getRawOriginal())->toHaveKey('status', ModerationState::PendingReview->value)
        ->and(StateMachineItem::query()->select('id')->findOrFail($item->id)->getRawOriginal())->not->toHaveKey('status');
});

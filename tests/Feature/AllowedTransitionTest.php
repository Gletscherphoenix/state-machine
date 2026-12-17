<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Exceptions\UnknownStateMachine;
use Gletscherphoenix\StateMachine\Rules\AllowedTransition;
use Illuminate\Support\Facades\Validator;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\PrioritizedItem;
use Gletscherphoenix\StateMachine\Tests\Fixtures\Priority;
use Gletscherphoenix\StateMachine\Tests\Fixtures\StateMachineItem;

/**
 * Validation errors for the status input against an item in the given state (or the model class for null).
 *
 * @return array<string, array<string>>
 */
function allowedTransitionErrors(mixed $value, ?ModerationState $current): array
{
    $model = $current instanceof ModerationState ? StateMachineItem::factory()->inState($current)->create() : StateMachineItem::class;

    return Validator::make(['status' => $value], ['status' => [new AllowedTransition($model, 'status')]])->errors()->toArray();
}

it('accepts states the current state may move to', function (mixed $value, ?ModerationState $current): void {
    expect(allowedTransitionErrors($value, $current))->toBe([]);
})->with([
    'allowed transition' => ['pending_review', ModerationState::None],
    'enum instance' => [ModerationState::Approved, ModerationState::PendingReview],
    'unchanged state' => ['approved', ModerationState::Approved],
    'the initial state for a new model' => ['none', null],
    'a state the initial state may move to for a new model' => ['pending_review', null],
]);

it('checks new models against their initial state', function (): void {
    expect(allowedTransitionErrors('approved', null))
        ->toBe(['status' => ['The status cannot change from None to Approved.']]);
});

it('requires an unset state to start in the initial state', function (): void {
    $item = StateMachineItem::factory()->inState(null)->create();

    expect(Validator::make(['status' => 'approved'], ['status' => [new AllowedTransition($item, 'status')]])->errors()->toArray())
        ->toBe(['status' => ['The status must start as None.']]);
});

it('rejects a state the current state may not move to', function (): void {
    expect(allowedTransitionErrors('approved', ModerationState::None))
        ->toBe(['status' => ['The status cannot change from None to Approved.']]);
});

it('rejects values that are no state', function (mixed $value): void {
    expect(allowedTransitionErrors($value, null))->toBe(['status' => ['The selected status is invalid.']]);
})->with([
    'unknown value' => ['published'],
    'array' => [['none']],
]);

it('rejects an attribute that is no state machine', function (): void {
    $validator = Validator::make(['name' => 'none'], ['name' => [new AllowedTransition(StateMachineItem::class, 'name')]]);

    expect(fn () => $validator->passes())->toThrow(UnknownStateMachine::class);
});

it('validates int-backed states given as int and rejects them as string', function (mixed $value, array $errors): void {
    $item = PrioritizedItem::factory()->create();

    expect(Validator::make(['priority' => $value], ['priority' => [new AllowedTransition($item, 'priority')]])->errors()->toArray())
        ->toBe($errors);
})->with([
    'int' => [2, []],
    'enum instance' => [Priority::Normal, []],
    'numeric string' => ['2', ['priority' => ['The selected priority is invalid.']]],
    'forbidden int' => [3, ['priority' => ['The priority cannot change from 1 to 3.']]],
]);

it('checks against the current state by default and against the original one on request', function (): void {
    $item = StateMachineItem::factory()->create();
    $item->transitionTo(ModerationState::PendingReview);

    expect(Validator::make(['status' => 'approved'], ['status' => [new AllowedTransition($item, 'status')]])->passes())->toBeTrue()
        ->and(Validator::make(['status' => 'approved'], ['status' => [(new AllowedTransition($item, 'status'))->againstOriginal()]])->errors()->toArray())
        ->toBe(['status' => ['The status cannot change from None to Approved.']]);
});

it('builds the rule fluently for a model', function (): void {
    $item = StateMachineItem::factory()->create();

    expect(Validator::make(['status' => 'approved'], ['status' => [AllowedTransition::for($item, 'status')]])->errors()->toArray())
        ->toBe(['status' => ['The status cannot change from None to Approved.']])
        ->and(Validator::make(['status' => 'pending_review'], ['status' => [AllowedTransition::for($item, 'status')->againstOriginal()]])->passes())->toBeTrue();
});

it('builds the rule fluently for a model class', function (): void {
    expect(Validator::make(['status' => 'approved'], ['status' => [AllowedTransition::for(StateMachineItem::class, 'status')]])->errors()->toArray())
        ->toBe(['status' => ['The status cannot change from None to Approved.']]);
});

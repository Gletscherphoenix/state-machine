<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Attributes\IsStateMachine;
use Gletscherphoenix\StateMachine\StateMachineDefinition;
use Gletscherphoenix\StateMachine\StateMachineMode;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Illuminate\Database\Eloquent\Model;

function moderationDefinition(): StateMachineDefinition
{
    return new StateMachineDefinition(ModerationState::class, 'status', ModerationState::None);
}

it('coerces cases and backing values to states', function (mixed $value, ?ModerationState $state): void {
    expect(moderationDefinition()->coerce($value))->toBe($state);
})->with([
    'case' => [ModerationState::Approved, ModerationState::Approved],
    'backing value' => ['approved', ModerationState::Approved],
    'unknown value' => ['published', null],
    'null' => [null, null],
    'array' => [['approved'], null],
]);

it('allows the transitions the enum lists, unchanged states and moving from unset to the initial state', function (?ModerationState $from, ?ModerationState $to, bool $isAllowed): void {
    expect(moderationDefinition()->allows($from, $to))->toBe($isAllowed);
})->with([
    'listed' => [ModerationState::None, ModerationState::PendingReview, true],
    'not listed' => [ModerationState::None, ModerationState::Approved, false],
    'unchanged' => [ModerationState::Approved, ModerationState::Approved, true],
    'unset to the initial state' => [null, ModerationState::None, true],
    'unset to a later state' => [null, ModerationState::Approved, false],
    'staying unset' => [null, null, true],
    'clearing' => [ModerationState::None, null, false],
]);

it('treats a state without allowed transitions as final, even towards other states', function (): void {
    expect(moderationDefinition()->allows(ModerationState::Approved, ModerationState::Rejected))->toBeFalse()
        ->and(moderationDefinition()->allows(ModerationState::Rejected, ModerationState::PendingReview))->toBeFalse();
});

it('carries the declared mode into the definition', function (StateMachineMode $mode): void {
    $definition = StateMachineDefinition::fromAttribute(new IsStateMachine(ModerationState::class, 'status', initial: ModerationState::None, mode: $mode), Model::class, []);

    expect($definition->mode)->toBe($mode);
})->with(StateMachineMode::cases());

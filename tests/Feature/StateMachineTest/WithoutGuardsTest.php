<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Exceptions\InvalidStateTransition;
use Gletscherphoenix\StateMachine\StateMachine;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\StateMachineItem;

it('skips the transition checks inside the callback and returns its result', function (): void {
    $item = StateMachine::withoutGuards(fn (): StateMachineItem => StateMachineItem::factory()->create(['status' => ModerationState::Approved]));

    expect($item->status)->toBe(ModerationState::Approved)
        ->and(StateMachine::withoutGuards(fn (): StateMachineItem => $item->transitionTo(ModerationState::None))->status)->toBe(ModerationState::None);
});

it('checks transitions again after the callback, even when it throws', function (): void {
    $item = StateMachineItem::factory()->create();

    expect(fn (): never => StateMachine::withoutGuards(fn (): never => throw new RuntimeException('failed')))->toThrow(RuntimeException::class)
        ->and(fn (): ModerationState => $item->status = ModerationState::Approved)->toThrow(InvalidStateTransition::class);
});

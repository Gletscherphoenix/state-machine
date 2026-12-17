<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Attributes\IsStateMachine;
use Gletscherphoenix\StateMachine\StateMachineMode;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;

it('rejects an empty attribute name', function (string $attribute): void {
    expect(fn (): IsStateMachine => new IsStateMachine(ModerationState::class, $attribute))
        ->toThrow(InvalidArgumentException::class, 'must not be empty');
})->with(['empty' => [''], 'blank' => ['  ']]);

it('rejects a force ability together with allowForce', function (): void {
    expect(fn (): IsStateMachine => new IsStateMachine(ModerationState::class, 'status', forceAbility: 'forceStatus', allowForce: true))
        ->toThrow(InvalidArgumentException::class, 'either forceAbility or allowForce');
});

it('treats direct assignments as in the default mode unless declared otherwise', function (): void {
    expect((new IsStateMachine(ModerationState::class, 'status'))->mode)->toBe(StateMachineMode::Default);
});

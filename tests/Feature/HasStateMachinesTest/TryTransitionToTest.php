<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\StateMachineItem;

it('moves to an allowed state and reports it', function (?ModerationState $from, ModerationState $to): void {
    $item = StateMachineItem::factory()->inState($from)->create();

    expect($item->tryTransitionTo($to, 'status'))->toBeTrue()
        ->and($item->status)->toBe($to);
})->with('allowed transitions');

it('keeps the state on a forbidden transition and reports it', function (?ModerationState $from, ModerationState $to): void {
    $item = StateMachineItem::factory()->inState($from)->create();

    expect($item->tryTransitionTo($to, 'status'))->toBeFalse()
        ->and($item->status)->toBe($from);
})->with('forbidden transitions');

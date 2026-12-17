<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\StateMachineItem;

it('allows an allowed transition without changing the state', function (?ModerationState $from, ModerationState $to): void {
    $item = StateMachineItem::factory()->inState($from)->create();

    expect($item->mayTransitionTo($to))->toBeTrue()
        ->and($item->status)->toBe($from);
})->with('allowed transitions');

it('denies a forbidden transition without changing the state', function (?ModerationState $from, ModerationState $to): void {
    $item = StateMachineItem::factory()->inState($from)->create();

    expect($item->mayTransitionTo($to))->toBeFalse()
        ->and($item->status)->toBe($from);
})->with('forbidden transitions');

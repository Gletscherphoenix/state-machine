<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Exceptions\ForcedTransitionNotAllowed;
use Gletscherphoenix\StateMachine\Tests\Fixtures\DualStateMachineItem;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\StateMachineItem;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;

use function Pest\Laravel\assertDatabaseHas;

it('forces a forbidden transition', function (?ModerationState $from, ModerationState $to): void {
    $item = StateMachineItem::factory()->inState($from)->create();

    $item->forceTransitionTo($to, 'status')->save();

    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'status' => $to->value]);
})->with('forbidden transitions');

it('forbids forcing a transition the force ability denies', function (): void {
    Gate::define('forceReviewStatus', fn (?Authenticatable $user): bool => false);
    $item = DualStateMachineItem::factory()->create();

    expect(fn () => $item->forceTransitionTo(ModerationState::Approved, 'review_status'))->toThrow(AuthorizationException::class)
        ->and($item->review_status)->toBe(ModerationState::None);
});

it('passes the transition to the force ability', function (): void {
    $abilityArguments = null;
    Gate::define('forceReviewStatus', function (?Authenticatable $user, ...$arguments) use (&$abilityArguments): bool {
        $abilityArguments = $arguments;

        return true;
    });
    $item = DualStateMachineItem::factory()->create();

    $item->forceTransitionTo(ModerationState::Approved, 'review_status');

    expect($abilityArguments)->toBe([$item, 'review_status', ModerationState::None, ModerationState::Approved])
        ->and($item->review_status)->toBe(ModerationState::Approved);
});

it('forbids forcing a state machine that allows no forced transitions', function (): void {
    $item = DualStateMachineItem::factory()->create();

    expect(fn (): DualStateMachineItem => $item->forceTransitionTo(ModerationState::Approved, 'status'))->toThrow(ForcedTransitionNotAllowed::class)
        ->and($item->status)->toBe(ModerationState::None);
});

<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Exceptions\InvalidStateTransition;
use Gletscherphoenix\StateMachine\Exceptions\StaleStateTransition;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\StateMachineItem;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

beforeEach(function (): void {
    Route::get('/invalid', function (): never {
        throw new InvalidStateTransition(new StateMachineItem(), 'status', ModerationState::None, ModerationState::Approved);
    });
    Route::get('/stale', function (): never {
        throw new StaleStateTransition(new StateMachineItem(), 'status', ModerationState::None, ModerationState::PendingReview);
    });
});

it('renders a rejected transition as 409 conflict', function (string $uri, string $message): void {
    config(['app.debug' => false]);

    getJson($uri)->assertConflict()->assertExactJson(['message' => $message]);
    get($uri)->assertConflict();
})->with([
    'invalid' => ['/invalid', 'This state transition is not allowed.'],
    'stale' => ['/stale', 'The state changed in the meantime. Reload and try again.'],
]);

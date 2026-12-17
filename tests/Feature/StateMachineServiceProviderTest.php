<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\StateMachineServiceProvider;
use Illuminate\Support\ServiceProvider;

it('publishes the translations under the state-machine-translations tag', function (): void {
    $paths = ServiceProvider::pathsToPublish(StateMachineServiceProvider::class, 'state-machine-translations');

    expect(array_values($paths))->toBe([lang_path('vendor/state-machine')]);
});

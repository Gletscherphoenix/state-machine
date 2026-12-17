<?php

declare(strict_types=1);

namespace Workbench\App\Providers;

use Gletscherphoenix\StateMachine\Events\StateTransitioned;
use Gletscherphoenix\StateMachine\StateMachine;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Workbench\App\Listeners\RecordOrderTransition;

final class WorkbenchServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Throw on invalid transitions (package default). Set to false to see the lenient mode, which logs a warning instead.
        StateMachine::preventInvalidTransitions();

        // The workbench has no users: allow forced transitions for guests.
        Gate::define('forceOrderStatus', fn (?Authenticatable $user): bool => true);

        Event::listen(StateTransitioned::class, RecordOrderTransition::class);
    }
}

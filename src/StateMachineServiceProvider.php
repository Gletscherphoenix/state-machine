<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine;

use Barryvdh\LaravelIdeHelper\Contracts\ModelHookInterface;
use Gletscherphoenix\StateMachine\IdeHelper\StateMachineModelHook;
use Illuminate\Support\ServiceProvider;

/**
 * Registers the state machine configuration singletons and makes the package translations (validation
 * messages) available under the `state-machine` namespace, publishable with the
 * `state-machine-translations` tag. When barryvdh/laravel-ide-helper is installed, it also registers the
 * model hook that documents the magic transition methods.
 */
final class StateMachineServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DefinitionRegistry::class);
        $this->app->singleton(InvalidTransitionReporter::class);
        $this->app->singleton(StateMachineResolver::class);
        $this->app->singleton(TransitionChecker::class);
        $this->app->singleton(TransitionJournal::class);
        $this->app->singleton(StaleTransitionClaimer::class);
        $this->app->singleton(TransitionAnnouncer::class);
        $this->app->singleton(StateMachineGuard::class);
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'state-machine');

        $this->publishes([
            __DIR__.'/../lang' => $this->app->langPath('vendor/state-machine'),
        ], 'state-machine-translations');

        $this->registerIdeHelperModelHook();
    }

    /**
     * Let barryvdh/laravel-ide-helper document the magic transition methods, when it is installed.
     */
    private function registerIdeHelperModelHook(): void
    {
        if (! interface_exists(ModelHookInterface::class)) {
            return;
        }

        $config = $this->app->make('config');
        $hooks = $config->get('ide-helper.model_hooks', []);

        if (is_array($hooks) && ! in_array(StateMachineModelHook::class, $hooks, true)) {
            $config->set('ide-helper.model_hooks', [...$hooks, StateMachineModelHook::class]);
        }
    }
}

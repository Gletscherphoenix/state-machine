<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\IdeHelper;

use Barryvdh\LaravelIdeHelper\Console\ModelsCommand;
use Barryvdh\LaravelIdeHelper\Contracts\ModelHookInterface;
use Gletscherphoenix\StateMachine\Concerns\HasStateMachines;
use Gletscherphoenix\StateMachine\StateMachineGuard;
use Illuminate\Database\Eloquent\Model;

/**
 * Adds the magic transition methods of {@see HasStateMachines}, such as transitionStatusTo(), to the
 * docblocks barryvdh/laravel-ide-helper generates for models. Registered automatically when that
 * package is installed.
 */
final class StateMachineModelHook implements ModelHookInterface
{
    public function run(ModelsCommand $command, Model $model): void
    {
        if (! in_array(HasStateMachines::class, class_uses_recursive($model), true)) {
            return;
        }

        foreach (StateMachineGuard::instance()->definitionsFor($model) as $definition) {
            $state = "\\{$definition->enum} \$state";

            foreach ($definition->magicMethods() as $magicMethod => $transitionMethod) {
                $command->setMethod(
                    $magicMethod,
                    $transitionMethod->returnType(),
                    $transitionMethod->takesMetadata() ? [$state, 'array $metadata = []'] : [$state],
                );
            }
        }
    }
}

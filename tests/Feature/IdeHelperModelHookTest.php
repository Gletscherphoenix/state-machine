<?php

declare(strict_types=1);

use Barryvdh\LaravelIdeHelper\IdeHelperServiceProvider;
use Gletscherphoenix\StateMachine\IdeHelper\StateMachineModelHook;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\PrioritizedItem;
use Gletscherphoenix\StateMachine\Tests\Fixtures\Priority;
use Gletscherphoenix\StateMachine\Tests\Fixtures\StateMachineItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

/**
 * The helper file ide-helper:models generates for the model.
 *
 * @param  class-string<Model>  $model
 */
function generateModelHelper(string $model): string
{
    app()->register(IdeHelperServiceProvider::class);
    $filename = tempnam(sys_get_temp_dir(), 'ide-helper');

    expect(Artisan::call('ide-helper:models', ['model' => [$model], '--nowrite' => true, '--filename' => $filename]))->toBe(0);

    $helper = File::get($filename);
    File::delete($filename);

    return $helper;
}

it('registers the model hook with laravel-ide-helper', function (): void {
    app()->register(IdeHelperServiceProvider::class);

    expect(config('ide-helper.model_hooks'))->toBe([StateMachineModelHook::class]);
});

it('documents the magic transition methods of the state machines', function (): void {
    $state = '\\'.ModerationState::class.' $state';

    expect(generateModelHelper(StateMachineItem::class))
        ->toContain("@method static static transitionStatusTo({$state}, array \$metadata = [])")
        ->toContain("@method static bool tryTransitionStatusTo({$state}, array \$metadata = [])")
        ->toContain("@method static static forceTransitionStatusTo({$state}, array \$metadata = [])")
        ->toContain("@method static bool mayTransitionStatusTo({$state})")
        ->and(generateModelHelper(PrioritizedItem::class))
        ->toContain('@method static static transitionPriorityTo(\\'.Priority::class.' $state, array $metadata = [])');
});

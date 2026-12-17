<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Tests\Fixtures\Factories;

use Gletscherphoenix\StateMachine\Tests\Fixtures\DualStateMachineItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DualStateMachineItem>
 */
final class DualStateMachineItemFactory extends Factory
{
    protected $model = DualStateMachineItem::class;

    public function definition(): array
    {
        return [];
    }
}

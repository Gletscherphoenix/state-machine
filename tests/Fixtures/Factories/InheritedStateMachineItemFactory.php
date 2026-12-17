<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Tests\Fixtures\Factories;

use Gletscherphoenix\StateMachine\Tests\Fixtures\InheritedStateMachineItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InheritedStateMachineItem>
 */
final class InheritedStateMachineItemFactory extends Factory
{
    protected $model = InheritedStateMachineItem::class;

    public function definition(): array
    {
        return [];
    }
}

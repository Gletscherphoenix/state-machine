<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Tests\Fixtures\Factories;

use Gletscherphoenix\StateMachine\Tests\Fixtures\PrioritizedItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PrioritizedItem>
 */
final class PrioritizedItemFactory extends Factory
{
    protected $model = PrioritizedItem::class;

    public function definition(): array
    {
        return [];
    }
}

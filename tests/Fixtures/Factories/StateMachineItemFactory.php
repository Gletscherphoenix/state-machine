<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Tests\Fixtures\Factories;

use Gletscherphoenix\StateMachine\StateMachine;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\StateMachineItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StateMachineItem>
 */
final class StateMachineItemFactory extends Factory
{
    protected $model = StateMachineItem::class;

    public function definition(): array
    {
        return [];
    }

    /**
     * Put the item into the given state, skipping the transition checks (it would start in the initial state).
     */
    public function inState(?ModerationState $state): static
    {
        return $this->afterMaking(function (StateMachineItem $item) use ($state): void {
            StateMachine::withoutGuards(function () use ($item, $state): void {
                $item->status = $state;
            });
        });
    }
}

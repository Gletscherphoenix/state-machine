<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Tests\Fixtures\Factories;

use Gletscherphoenix\StateMachine\StateMachine;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\RelaxedStateMachineItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RelaxedStateMachineItem>
 */
final class RelaxedStateMachineItemFactory extends Factory
{
    protected $model = RelaxedStateMachineItem::class;

    public function definition(): array
    {
        return [];
    }

    /**
     * Put the item into the given state, skipping the transition checks (it would start in the initial state).
     */
    public function inState(?ModerationState $state): static
    {
        return $this->afterMaking(function (RelaxedStateMachineItem $item) use ($state): void {
            StateMachine::withoutGuards(function () use ($item, $state): void {
                $item->status = $state;
            });
        });
    }
}

<?php

declare(strict_types=1);

namespace Workbench\App\Listeners;

use Gletscherphoenix\StateMachine\Events\StateTransitioned;
use Workbench\App\Enums\OrderStatus;
use Workbench\App\Models\Order;
use Workbench\App\Models\OrderTransition;

final class RecordOrderTransition
{
    /**
     * @param  StateTransitioned<OrderStatus>  $event
     */
    public function handle(StateTransitioned $event): void
    {
        if (! $event->model instanceof Order) {
            return;
        }

        OrderTransition::query()->create([
            'order_id' => $event->model->id,
            'from' => $event->from?->value,
            'to' => $event->to?->value,
            'forced' => $event->forced,
        ]);
    }
}

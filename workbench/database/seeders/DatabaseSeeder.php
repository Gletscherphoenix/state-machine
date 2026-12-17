<?php

declare(strict_types=1);

namespace Workbench\Database\Seeders;

use Illuminate\Database\Seeder;
use Gletscherphoenix\StateMachine\StateMachine;
use Workbench\App\Enums\OrderStatus;
use Workbench\App\Models\Order;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([OrderStatus::Draft, OrderStatus::Placed, OrderStatus::Paid, OrderStatus::Shipped] as $status) {
            StateMachine::withoutGuards(fn (): Order => Order::factory()->createOne(['status' => $status]));
        }
    }
}

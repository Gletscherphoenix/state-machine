<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Rules\AllowedTransition;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Workbench\App\Enums\OrderStatus;
use Workbench\App\Models\Order;

Route::get('/', fn (): Factory|View => view('orders', [
    'orders' => Order::query()->with('transitions')->orderBy('id')->get(),
    'states' => OrderStatus::cases(),
]))->name('orders.index');

Route::post('/orders', function () {
    Order::factory()->create();

    return to_route('orders.index');
})->name('orders.store');

// Validated through the AllowedTransition rule, then moved with transitionTo().
Route::post('/orders/{order}/transition', function (Request $request, Order $order) {
    $validated = $request->validateWithBag("order{$order->id}", [
        'status' => ['required', new AllowedTransition($order, 'status')],
    ]);

    $order->transitionTo(OrderStatus::from($validated['status']))->save();

    return to_route('orders.index');
})->name('orders.transition');

// Skips the allowed transitions; authorized through the forceOrderStatus gate ability.
Route::post('/orders/{order}/force', function (Request $request, Order $order) {
    $order->forceTransitionTo(OrderStatus::from($request->string('status')->toString()))->save();

    return to_route('orders.index');
})->name('orders.force');

// Direct assignment without validation: a forbidden transition throws InvalidStateTransition right at the assignment (409).
Route::post('/orders/{order}/assign', function (Request $request, Order $order) {
    $order->status = OrderStatus::from($request->string('status')->toString());
    $order->save();

    return to_route('orders.index');
})->name('orders.assign');

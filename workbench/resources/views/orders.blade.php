<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>State Machine Workbench</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 2rem auto; max-width: 960px; padding: 0 1rem; color: #222; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border-bottom: 1px solid #ddd; padding: .5rem; text-align: left; vertical-align: top; }
        form { display: inline; }
        .error { color: #b00020; }
        .muted { color: #777; font-size: .9em; }
        code { background: #f3f3f3; padding: 0 .25rem; }
    </style>
</head>
<body>
<h1>State Machine Workbench</h1>
<p class="muted">
    <code>Order::status</code> uses <code>OrderStatus</code>:
    draft &rarr; placed|cancelled, placed &rarr; paid|cancelled, paid &rarr; shipped|cancelled, shipped &rarr; delivered.
    <br>
    <strong>Transition</strong> validates with <code>AllowedTransition</code>,
    <strong>Force</strong> skips the check (gate <code>forceOrderStatus</code>),
    <strong>Assign</strong> sets the attribute directly (forbidden moves throw <code>InvalidStateTransition</code>).
</p>

<form method="post" action="{{ route('orders.store') }}">
    @csrf
    <button>New order</button>
</form>

<table>
    <thead>
    <tr><th>Order</th><th>Status</th><th>Allowed next</th><th>Change</th><th>Transitions (StateTransitioned)</th></tr>
    </thead>
    <tbody>
    @foreach ($orders as $order)
        <tr>
            <td>#{{ $order->id }} {{ $order->reference }}</td>
            <td><strong>{{ $order->status?->label() ?? '—' }}</strong></td>
            <td>{{ collect($order->availableTransitions())->map->label()->join(', ') ?: 'final' }}</td>
            <td>
                @foreach (['transition' => 'Transition', 'force' => 'Force', 'assign' => 'Assign'] as $action => $label)
                    <form method="post" action="{{ route("orders.{$action}", $order) }}">
                        @csrf
                        <select name="status">
                            @foreach ($states as $state)
                                <option value="{{ $state->value }}">{{ $state->label() }}</option>
                            @endforeach
                        </select>
                        <button>{{ $label }}</button>
                    </form>
                    <br>
                @endforeach
                @foreach ($errors->getBag("order{$order->id}")->all() as $message)
                    <div class="error">{{ $message }}</div>
                @endforeach
            </td>
            <td class="muted">
                @forelse ($order->transitions as $transition)
                    {{ $transition->from ?? 'null' }} &rarr; {{ $transition->to ?? 'null' }}@if ($transition->forced) (forced)@endif<br>
                @empty
                    —
                @endforelse
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
</body>
</html>

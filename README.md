# State Machine

Enum based state machines for Eloquent model attributes.

> [!WARNING]
> the package is still WIP and may change its public API.

A backed enum describes the states and which state may move to which. A PHP attribute on the model
declares which column is a state machine. The package then checks every change of that column made
through Eloquent: direct assignments (also through `fill()`, `update()` and `create()`) when they are
made, explicit `transitionTo()` calls, and form validation.

- Plain backed enums, no state classes
- Several state machines per model, inherited by model subclasses
- Initial states: new models start in a declared state
- Direct assignments (`$order->status = ...`) are checked right where they happen
- Per state machine: default, relaxed (assignments chain like `transitionTo()`) or strict (state changes only through the transition methods) assignment mode
- Forced transitions, only where the state machine allows them (optionally through a gate ability)
- `AllowedTransition` validation rule (English and German messages included)
- `StateTransitioning` (cancellable) and `StateTransitioned` events, one per step
- Invalid transitions throw by default; a lenient mode (log a warning) helps clean up legacy code

## Requirements

| Package | Versions   |
|---------|------------|
| PHP     | 8.3 – 8.5  |
| Laravel | 12, 13     |

Only the current minor releases of Laravel 12 and 13 are tested and supported, not every release
since 12.0.0. Keep your app on a current 12.x or 13.x release.

The test suite runs against SQLite only. MySQL, MariaDB and PostgreSQL are expected to work but are
not tested in CI, including the code paths that depend on the database driver: the stale-transition
claim (affected-row count of a conditional update) and integer columns returned as numeric strings.
Report problems you see with them.

## Installation

```bash
composer require gletscherphoenix/state-machine:dev-main
```

No version has been tagged yet: Packagist only offers `dev-main`, so name it in the constraint. Your
app's `minimum-stability` can stay `stable`. Until 1.0.0 the API may change between commits; read the
[changelog](CHANGELOG.md) before running `composer update`. `composer.lock` pins the installed commit;
to pin it in `composer.json` as well, require `dev-main#<commit-hash>`.

The service provider is registered through package discovery. There is no migration: the state lives
in a regular column of your table (a `string` column for string-backed enums, an integer column for
int-backed ones).

## Usage

### 1. Describe the states

Implement `HasTransitions` on a backed enum and list the allowed moves. A state with no allowed moves
is final.

```php
use Gletscherphoenix\StateMachine\Contracts\HasTransitions;

enum OrderStatus: string implements HasTransitions
{
    case Draft = 'draft';
    case Placed = 'placed';
    case Paid = 'paid';
    case Shipped = 'shipped';
    case Cancelled = 'cancelled';

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Placed, self::Cancelled],
            self::Placed => [self::Paid, self::Cancelled],
            self::Paid => [self::Shipped],
            self::Shipped, self::Cancelled => [],
        };
    }
}
```

### 2. Declare the state machine on the model

```php
use Gletscherphoenix\StateMachine\Attributes\IsStateMachine;
use Gletscherphoenix\StateMachine\Concerns\HasStateMachines;
use Illuminate\Database\Eloquent\Model;

#[IsStateMachine(OrderStatus::class, 'status', initial: OrderStatus::Draft)]
class Order extends Model
{
    use HasStateMachines;
}
```

The model needs the `HasStateMachines` trait: without it nothing would be guarded, so reading the
declared state machines (when the model is created, or through `StateMachine::definitionsFor()`)
throws a `LogicException`.

Every state machine needs an initial state: either `initial:` on the attribute or a default in the
model's `$attributes` (`protected $attributes = ['status' => 'draft'];`). Without one, creating the
model throws a `LogicException`. New models start in the initial state. Defaults set through
Laravel 13's `defaults()` method are not read; use `initial:` or `$attributes` for state machines.

The attribute is cast to the enum automatically. Do not cast it yourself: a cast in `$casts` or
`casts()` would replace the package cast that does the checking, so it throws a `LogicException`.

Repeat `#[IsStateMachine]` for more state machines on the same model. Subclasses inherit the state
machines of their parent models; declaring the same attribute again replaces the parent's declaration.

### 3. Change the state

```php
$order->transitionTo(OrderStatus::Placed)->save();   // throws InvalidStateTransition if not allowed

$order->mayTransitionTo(OrderStatus::Paid);           // bool, changes nothing
$order->tryTransitionTo(OrderStatus::Paid);           // bool, moves only if allowed, never throws
$order->availableTransitions();                       // [OrderStatus::Paid, OrderStatus::Cancelled]

$order->status = OrderStatus::Shipped;                // direct assignment, checked right here
$order->save();
```

Prefer the transition methods. Direct assignments (also through `fill()`, `update()` and `create()`)
are checked when they are made, so the exception points at the offending line. They are checked
against the **original** (saved) value, so several assignments before one save cannot chain
transitions. `transitionTo()` checks against the **current** value, so chained calls may pass through
intermediate states before one save:

```php
$order->transitionTo(OrderStatus::Placed)->transitionTo(OrderStatus::Paid)->save(); // ok
$order->status = OrderStatus::Placed;
$order->status = OrderStatus::Paid;                                                 // throws: draft → paid
```

Rules every check follows:

- Keeping the current state is always allowed, even if the enum does not list the state itself. An
  enum cannot forbid it, neither through `allowedTransitions()` nor through `GuardsTransitions`.
- An unset state (`null`, e.g. a legacy row) may only move to the initial state.
- Clearing a state (to `null`) counts as a transition and is rejected.
- Otherwise the target must be in `allowedTransitions()` of the current state (and accepted by
  `GuardsTransitions`, if the enum implements it).

The transition methods accept metadata (reason, causer, ...) that is passed on to the events:

```php
$order->transitionTo(OrderStatus::Cancelled, metadata: ['reason' => $request->input('reason')]);
```

When a model has several state machines using the same enum, pass the attribute:

```php
$order->transitionTo(OrderStatus::Paid, 'payment_status');
$order->availableTransitions('payment_status');
```

Or name the state machine in the method. Each state machine gets four magic methods, named after the
attribute in StudlyCase:

```php
$order->transitionStatusTo(OrderStatus::Paid);               // transitionTo(OrderStatus::Paid, 'status')
$order->tryTransitionPaymentStatusTo(PaymentStatus::Paid);   // tryTransitionTo(PaymentStatus::Paid, 'payment_status')
$order->forceTransitionPaymentStatusTo(PaymentStatus::Refunded, ['reason' => 'chargeback']);
$order->mayTransitionStatusTo(OrderStatus::Shipped);
```

They take the state and, except `may…To()`, metadata, and behave exactly like the methods they call.
They are provided through `__call()`, so a model that defines `__call()` itself, or uses another trait
that does, must forward to the trait's `__call()` (`use HasStateMachines { __call as stateMachineCall; }`).

### Assignment modes

How direct assignments (also through `fill()`, `update()` and `create()`) are treated is chosen per
state machine with `mode:`. The transition methods and forced transitions work the same in every mode.

```php
use Gletscherphoenix\StateMachine\StateMachineMode;

#[IsStateMachine(OrderStatus::class, 'status', initial: OrderStatus::Draft, mode: StateMachineMode::Strict)]
```

| Mode                         | Direct assignments                                                                          |
|------------------------------|---------------------------------------------------------------------------------------------|
| `StateMachineMode::Default`  | checked against the **original** value; several assignments before one save cannot chain   |
| `StateMachineMode::Relaxed`  | checked against the **current** value like `transitionTo()`; they chain, one event per step |
| `StateMachineMode::Strict`   | must not change the state: throw `DirectAssignmentNotAllowed`                               |

```php
// relaxed
$order->status = OrderStatus::Placed;
$order->status = OrderStatus::Paid;              // ok: placed → paid
$order->save();                                  // two StateTransitioned events

// strict
$order->status = OrderStatus::Placed;            // throws DirectAssignmentNotAllowed
$order->transitionTo(OrderStatus::Placed);       // ok
$order->update(['status' => OrderStatus::Placed, 'note' => '...']); // ok: keeps the current state
```

A strict state machine still lets through assignments that keep the current state (e.g. an
`update($request->validated())` with an unchanged status), and setting the initial state on a model
without a state. `DirectAssignmentNotAllowed` is a programming error: it is thrown even when invalid
transitions are handled leniently, and it does not go to the custom handler. `StateMachine::withoutGuards()` lets every assignment
through, so factories and seeders can still put models into a later state. Relaxed assignments cannot
force a transition either; use `forceTransitionTo()`.

#### IDE completion and static analysis

The magic methods are not visible to your IDE or to PHPStan on their own.

**[barryvdh/laravel-ide-helper](https://github.com/barryvdh/laravel-ide-helper):** nothing to set up.
When the package is installed, this package registers a model hook, so `php artisan ide-helper:models`
documents the magic methods of every state machine along with the rest of the model.

**[Laravel Idea](https://laravel-idea.com):** Laravel Idea has no extension point that could derive the
methods from `#[IsStateMachine]`, but it reads `@method` tags like PhpStorm does. Either generate them
with laravel-ide-helper as above (`ide-helper:models --write` puts them into the model's docblock,
`--nowrite` into `_ide_helper_models.php`), or add them by hand:

```php
/**
 * @method $this transitionStatusTo(OrderStatus $state, array<string, mixed> $metadata = [])
 * @method bool tryTransitionStatusTo(OrderStatus $state, array<string, mixed> $metadata = [])
 * @method $this forceTransitionStatusTo(OrderStatus $state, array<string, mixed> $metadata = [])
 * @method bool mayTransitionStatusTo(OrderStatus $state)
 * @method $this transitionPaymentStatusTo(PaymentStatus $state, array<string, mixed> $metadata = [])
 * @method bool tryTransitionPaymentStatusTo(PaymentStatus $state, array<string, mixed> $metadata = [])
 * @method $this forceTransitionPaymentStatusTo(PaymentStatus $state, array<string, mixed> $metadata = [])
 * @method bool mayTransitionPaymentStatusTo(PaymentStatus $state)
 */
#[IsStateMachine(OrderStatus::class, 'status', initial: OrderStatus::Draft)]
#[IsStateMachine(PaymentStatus::class, 'payment_status', initial: PaymentStatus::Pending)]
class Order extends Model
{
    use HasStateMachines;
}
```

The same tags let PHPStan and Larastan check the calls.

Query by state with the scopes:

```php
Order::query()->whereState(OrderStatus::Paid)->get();
Order::query()->whereInStates([OrderStatus::Placed, OrderStatus::Paid])->get();
```

### Creating models in a later state

Since new models start in the initial state, creating one in a later state is a transition from the
initial state and is checked. Factories and seeders that need models in a later state skip the checks
with `StateMachine::withoutGuards()`:

```php
StateMachine::withoutGuards(fn () => Order::factory()->create(['status' => OrderStatus::Paid]));
```

Or offer it as a factory state:

```php
public function inStatus(OrderStatus $status): static
{
    return $this->afterMaking(fn (Order $order) => StateMachine::withoutGuards(function () use ($order, $status): void {
        $order->status = $status;
    }));
}
```

> [!WARNING]
> `withoutGuards()` switches the checks off for **everything** that runs inside the callback, not
> only for the model you pass in: observers, event listeners, other models, and a factory's
> `afterCreating()` callbacks that transition related models are all unguarded too. Keep the callback
> as small as possible and never wrap application code in it.

### Forced transitions

A forced transition moves to a state the current state does not allow directly: off the path
(`shipped` back to `draft`) or further along it (`draft` straight to `paid`). Forced transitions are
meant for backoffice and support users who correct or reset a state.

`forceTransitionTo()` skips the allowed-transition check. It is denied (`ForcedTransitionNotAllowed`)
unless the state machine allows it. Name a gate ability to authorize it; the ability receives the
model, the attribute, the current and the target state:

```php
#[IsStateMachine(OrderStatus::class, 'status', initial: OrderStatus::Draft, forceAbility: 'forceOrderStatus')]
class Order extends Model { /* ... */ }

Gate::define('forceOrderStatus', fn (User $user, Order $order, string $attribute, ?OrderStatus $from, OrderStatus $to): bool
    => $user->isAdmin());

$order->forceTransitionTo(OrderStatus::Draft)->save(); // AuthorizationException when denied
```

The ability is checked with the model as its first argument, so Laravel looks for a **policy** of the
model first. If `OrderPolicy` has a method named like the ability, that method decides, after the
policy's `before()`, and the closure given to `Gate::define()` is not called. An admin bypass in
`before()` then allows every forced transition. Defining the ability as a policy method is fine, and
keeps it next to the model's other abilities:

```php
#[IsStateMachine(OrderStatus::class, 'status', initial: OrderStatus::Draft, forceAbility: 'forceStatus')]
class Order extends Model { /* ... */ }

class OrderPolicy
{
    public function forceStatus(User $user, Order $order, string $attribute, ?OrderStatus $from, OrderStatus $to): bool
    {
        return $user->isSupport();
    }
}
```

Choose one place: a `Gate::define()` closure and a policy method of the same name do not combine.

Gate checks need a user. For state machines forced only from jobs or commands, you can allow forced
transitions without a check instead and authorize in your own code:

```php
#[IsStateMachine(OrderStatus::class, 'status', initial: OrderStatus::Draft, allowForce: true)]
```

> [!WARNING]
> `allowForce: true` is not tied to jobs or commands: it allows `forceTransitionTo()` for **every**
> caller, HTTP controllers included. A controller added later that passes user input to
> `forceTransitionTo()` skips the graph without any authorization. Prefer `forceAbility`; use
> `allowForce` only when no request can reach a forced transition of that state machine.

Declare one of the two: `forceAbility` together with `allowForce: true` throws an `InvalidArgumentException`.

### Validation

`AllowedTransition` checks that input is a state of the enum and a state the model's current state may
move to. Given the model class, it checks a new model, which starts in the initial state.

```php
use Gletscherphoenix\StateMachine\Rules\AllowedTransition;

$request->validate([
    'status' => ['required', new AllowedTransition($order, 'status')],
]);

// or fluently
$request->validate([
    'status' => ['required', AllowedTransition::for($order, 'status')],
]);

// creating: the state must be reachable from the initial state
$request->validate([
    'status' => ['required', new AllowedTransition(Order::class, 'status')],
]);
```

Like `transitionTo()`, the rule checks against the current value of the model. Input you assign
directly (`$order->update($request->validated())`) is checked against the original value instead
(in the default mode; relaxed state machines check it against the current value like the rule, and
strict ones refuse it).
For a model that was changed earlier in the request, both can disagree; check such input with
`->againstOriginal()`:

```php
(new AllowedTransition($order, 'status'))->againstOriginal()
```

> [!WARNING]
> Without `againstOriginal()`, validation can pass while the following `update()` throws (or the
> other way round) when the model already has an unsaved state change. If you are not sure which one
> you need, use `transitionTo()` with the default rule, or `update()` with `againstOriginal()`.

#### Normalize input for int-backed enums

Input is not normalized. A state is a case of the enum or its backing value of the backing type, so
for an int-backed enum `2` is a state but `"2"` is not: the rule reports it as an invalid state, and
assigning it throws an `InvalidArgumentException`. HTTP form input is always a string, so convert it
before validating and assigning it; JSON APIs that send real integers need nothing:

```php
protected function prepareForValidation(): void
{
    $this->merge(['priority' => $this->integer('priority')]);
}
```

If the enum has a `label(): string` method, error messages use it instead of the raw value.
Messages live under the `state-machine::validation` translation namespace (`invalid_state`,
`transition_not_allowed`, `initial_state_required`). Publish them to customize:

```bash
php artisan vendor:publish --tag=state-machine-translations
```

### Events

While saving, `StateTransitioning` is dispatched for every step the save is about to persist. A
listener that returns `false` cancels the save, which then returns `false` (like a `saving` listener).
Like Eloquent's halting model events, the first listener that returns anything other than `null` stops
the remaining listeners, so return `null` (or nothing) to let the save go on:

```php
Event::listen(function (StateTransitioning $event): ?bool {
    if ($event->to === OrderStatus::Shipped && ! $event->model->isPaidInFull()) {
        return false;
    }

    return null;
});
```

After the save, `StateTransitioned` is dispatched once per step with `model`, `attribute`, `from`
(`null` when the model was created), `to`, `forced` and `metadata`. `from` and `to` are typed as
`HasTransitions`; both events are generic over the state enum, so static analysis knows the enum when
a listener declares it (`@param StateTransitioned<OrderStatus> $event`). Chained `transitionTo()` calls
before one save dispatch one event each. `forced` is `true` for a forced transition: a step to a
state the previous state does not allow directly, off the path or skipping ahead, however it was
made (`forceTransitionTo()`, `withoutGuards()`, or let through in lenient mode or by a handler). A
`forceTransitionTo()` to a state the enum allows is a regular step (`forced: false`). Only the enum's
list counts:
`GuardsTransitions` conditions were checked when the transition was made and are not asked again.
Failed saves dispatch nothing, and neither does assigning the current state again: it is no step. To
forbid re-entering a state (approving twice), check for it in a `saving` listener.

Change states **before** calling `save()`, not in a `saving` listener or observer. The package
dispatches `StateTransitioning` from its own `saving` listener, which runs before yours. A state your
`saving` listener changes was never announced, so no `StateTransitioning` listener could cancel it,
but it still shows up in `StateTransitioned`.

```php
use Gletscherphoenix\StateMachine\Events\StateTransitioned;

Event::listen(function (StateTransitioned $event): void {
    activity()->performedOn($event->model)->log("{$event->attribute}: {$event->from?->value} → {$event->to?->value}");
});
```

`StateTransitioned` is dispatched after the database transaction commits, so listeners never see a
transition that was rolled back. It serializes the model as an identifier, so queued listeners get it
fresh from the database. Writes that must be part of the same transaction (a history row, for
example) belong in a `StateTransitioning` listener or a model observer instead.

Queued `StateTransitioned` listeners:

- see the model as it is when the job runs, which may already be in a later state. Use
  `$event->from` and `$event->to`, not `$event->model->status`, to know what the step was.
- need serializable metadata: the metadata is serialized as it is, so a closure or a resource in it
  makes queueing fail. Keep it to scalars, arrays and models.

### Conditions on the model

`StateTransitioning` listeners keep conditions out of the enum. If you prefer them next to the graph,
implement `GuardsTransitions` instead of `HasTransitions`. It is asked for every transition the enum
lists, at the moment of the transition, by all transition methods, assignments, `mayTransitionTo()`,
`availableTransitions()` and the validation rule:

```php
enum OrderStatus: string implements GuardsTransitions
{
    // cases and allowedTransitions() as above

    public function allowsTransitionTo(HasTransitions $to, Model $model, string $attribute): bool
    {
        return $to !== self::Shipped || $model->isPaidInFull();
    }
}
```

### Handling invalid transitions

How invalid transitions are handled is configured globally and is independent of the per state
machine [assignment mode](#assignment-modes) (`StateMachineMode`): "strict" in this package only
ever means `StateMachineMode::Strict`.

Invalid transitions throw `InvalidStateTransition` by default. Keep it that way in every
environment, production included: production is where the guard protects real data and where user
input reaches your models.

The lenient mode only logs a warning and lets the transition through. It is meant as a temporary
aid, e.g. to find the invalid transitions legacy code makes before you turn the guard on. Switch it
on in a service provider and remove the call again once the log stays quiet:

```php
use Gletscherphoenix\StateMachine\StateMachine;

public function boot(): void
{
    StateMachine::preventInvalidTransitions(false); // temporary: log and let through
}
```

> [!WARNING]
> In lenient mode every invalid transition is saved: a shipped order can go back to draft, a
> rejected document can be published. Do not use it to silence exceptions in production. The API
> mirrors `Model::preventLazyLoading()`, but the risk does not: lazy loading costs performance, an
> invalid transition corrupts business state.

Or replace the exception with your own handler. The handler decides what happens to the invalid
transition: it receives the `InvalidStateTransition` that would be thrown, and

- if it **throws** (that exception or your own), the transition is blocked,
- if it **returns**, the transition goes through and is saved like an allowed one.

Letting chosen transitions through is what the handler is for. Pass `null` to restore the default.
The exception carries `model`, `attribute`, `from`, `to` (`null` only when a direct assignment clears
the attribute) and `source`, which tells a direct assignment from a transition method:

```php
// report every invalid transition and still block it
StateMachine::handleInvalidTransitionUsing(function (InvalidStateTransition $exception): never {
    report($exception);

    throw $exception;
});

// let one kind through on purpose, block the rest
StateMachine::handleInvalidTransitionUsing(function (InvalidStateTransition $exception): void {
    if ($exception->source !== TransitionSource::Assignment || ! $exception->model instanceof LegacyOrder) {
        throw $exception;
    }

    report($exception); // goes through
});
```

> [!CAUTION]
> A handler that returns without throwing switches the guard off for that transition: the invalid
> state is saved. `StateMachine::preventsInvalidTransitions()` still returns `true`. A handler that
> only reports (`fn ($exception) => report($exception)`) lets **every** invalid transition through.
> Always end with `throw` unless you mean to let the transition through.

### Concurrent transitions

The checks run in PHP against the state the model was loaded with. Two requests that load the same
order in `placed` can both pass them, one moving it to `paid` and the other to `cancelled`; the last
save wins and both dispatch their events. For workflows where that matters, lock the row while
changing it:

```php
DB::transaction(function () use ($orderId): void {
    $order = Order::query()->lockForUpdate()->findOrFail($orderId);

    $order->transitionTo(OrderStatus::Paid)->save();
});
```

Or let the package refuse stale transitions everywhere (off by default):

```php
StateMachine::preventStaleTransitions();
StateMachine::preventsStaleTransitions(); // true
```

Before the update, each changed state is then claimed with a conditional update that only matches
while the stored state is still the loaded one; otherwise the save throws `StaleStateTransition`.
That costs one extra query per changed state. Save inside a database transaction, so a later failure
(another listener cancelling the update, a constraint violation) rolls the claim back.

### What is not guarded

The checks live in the Eloquent model. Writes that do not go through a model attribute are not
checked:

- query builder writes: `Order::query()->whereKey($id)->update(['status' => 'shipped'])`, `upsert()`,
  `insert()`, `DB::table(...)`,
- `setRawAttributes()` and other raw attribute writes,
- `replicate()`, which copies the attributes raw: the copy is saved in the original's state (e.g.
  `shipped`), the only trace is a `StateTransitioned` event with `forced: true`,
- `StateMachine::withoutGuards()`, on purpose.

Reset the state of a replicated model before saving it, with a transition or deliberately unguarded:

```php
$copy = $order->replicate();
StateMachine::withoutGuards(fn () => $copy->forceFill(['status' => OrderStatus::Draft]));
$copy->save();
```

`saveQuietly()` and `Model::withoutEvents()` are still checked, but dispatch no `StateTransitioning`
or `StateTransitioned` events (and skip the stale-transition claim).

For hard guarantees, add a database constraint as well, e.g. a `CHECK` constraint on the allowed
values or a trigger that rejects forbidden transitions.

### State transitions are not authorization

The package checks whether the **graph** allows a transition, not whether the **current user** may
make it. With the state column mass assignable (in `$fillable`, or `$guarded = []`), every user who
may edit an order can take every allowed transition through the edit form:

```php
$order->update($request->validated()); // a customer sends status=paid: placed → paid is allowed
```

`AllowedTransition` validates against the graph as well, so passing validation does not make the
input safe. For models users edit:

- keep state columns out of `$fillable` and change states with the transition methods in code that
  has checked who is acting,
- prefer `StateMachineMode::Strict` for user-facing models, so a state cannot change through
  `fill()` or `update()` at all,
- authorize each transition, with a policy before calling `transitionTo()` or in a
  `StateTransitioning` listener:

```php
Gate::authorize('pay', $order);
$order->transitionTo(OrderStatus::Paid)->save();
```

Forced transitions are meant for backoffice and support users who correct or reset a state. Put
them behind a `forceAbility` (see [Forced transitions](#forced-transitions)).

### Reading the declared state machines

`StateMachine::definitionsFor()` returns the state machines a model class declares, keyed by
attribute, e.g. to list the states in an admin UI. Each definition has the readonly properties
`enum`, `attribute`, `initial`, `forceAbility`, `allowForce` and `mode`; its methods are internal.

```php
foreach (StateMachine::definitionsFor(Order::class) as $attribute => $definition) {
    $states = $definition->enum::cases();
}
```

### Removing or renaming states

A stored value that is no longer a case of the enum (a case was removed or its value renamed, or a
legacy import wrote something else) throws a `ValueError` **every time the attribute is read**: in
`toArray()`, API resources, admin lists, not only in transitions. Migrate the data first, then change
the enum:

```php
// migration, before the case is removed
DB::table('orders')->where('status', 'on_hold')->update(['status' => 'placed']);
```

Unvalidated input hits the same `ValueError` when it is assigned: an unknown string from a request
becomes a 500 response, not a 422. Validate state input with `AllowedTransition` (or Laravel's `Enum`
rule) before assigning it.

### Exceptions

| Exception                    | Thrown when                                                                                   |
|------------------------------|-----------------------------------------------------------------------------------------------|
| `InvalidStateTransition`     | a transition is not allowed (not lenient, no custom handler); renders as 409 Conflict         |
| `StaleStateTransition`       | the stored state changed since the model was loaded (opt-in); renders as 409 Conflict         |
| `ForcedTransitionNotAllowed` | `forceTransitionTo()` on a state machine without `forceAbility` or `allowForce`               |
| `DirectAssignmentNotAllowed` | a direct assignment changes the state of a strict state machine                               |
| `AuthorizationException`     | the `forceAbility` gate denies a forced transition                                            |
| `UnknownStateMachine`        | the attribute is no state machine, the state fits none, or several (pass the attribute)       |
| `MissingAttributeException`  | a saved model was loaded without the state attribute (partial `select()`)                     |
| `InvalidArgumentException`   | a raw value of the wrong type is assigned, or `#[IsStateMachine]` is invalid                  |
| `ValueError`                 | a raw value that is no case of the enum is assigned, or read from the database                |
| `LogicException`             | a state machine has no initial state, is declared twice, its attribute is cast explicitly, or the model lacks the `HasStateMachines` trait |

`InvalidStateTransition` and `StaleStateTransition` render as 409 Conflict (JSON when the request
expects it): a stale form or a double submit is the client's conflict, not a server error. Their
`render()` method runs before the handlers registered with `withExceptions()->render()`; to render
them differently, map them to your own exception in `bootstrap/app.php`:

```php
->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->map(InvalidStateTransition::class, fn (InvalidStateTransition $e) => new MyConflict($e->getMessage(), previous: $e));
})
```

Unlike Laravel's own `HttpException`s, both are still **reported**, on purpose. They render as a
client error, but they are not always the client's fault: an `InvalidStateTransition` is just as often
a bug in your code (a transition your workflow should never attempt), and frequent
`StaleStateTransition`s point to a real race between users or jobs. Neither should disappear silently
by default. Once you know they only come from stale forms and double submits, leave them out of your
logs and error tracker:

```php
->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->dontReport([InvalidStateTransition::class, StaleStateTransition::class]);
})
```

## Extending

The package's classes are `final`: the public API is the attributes, the trait's methods, the rule,
the events, the exceptions, the `StateMachine` configuration and the definitions' properties, which
leaves room to change the internals without breaking apps. Instead of subclassing, use the extension points:

| To change                          | Use                                                                    |
|------------------------------------|------------------------------------------------------------------------|
| what happens on invalid transitions | `StateMachine::handleInvalidTransitionUsing()` or the lenient mode    |
| how the exceptions render          | `$exceptions->map(...)` in `bootstrap/app.php`                         |
| validation messages                | the published translations (`state-machine-translations`)              |
| when a transition may happen       | `StateTransitioning` listeners or `GuardsTransitions`                  |
| what happens after a transition    | `StateTransitioned` listeners                                          |
| the validation rule                | wrap `AllowedTransition` in your own rule and delegate to it           |

## AI agents

The package ships a guideline and a `state-machine-development` skill for
[Laravel Boost](https://github.com/laravel/boost), so coding agents know how to declare, change,
validate and test state machines. Boost installs them for direct dependencies of your app:

```bash
php artisan boost:install   # first setup
php artisan boost:update    # after requiring or updating the package
```

The guideline ends up in your agent guidelines (`AGENTS.md`, `CLAUDE.md`, ...), the skill in your
agents' skill directories (`.claude/skills`, `.agents/skills`, ...). To leave them out, exclude them
with Boost's `boost.guidelines.exclude` and `boost.skills.exclude` config.

## Planned features

Not available yet, but planned:

- **Per state machine configuration:** options on `#[IsStateMachine]` (e.g. `preventStale: true`,
  how invalid transitions are handled) that override the global `StateMachine` settings.
- **How a step happened:** each step records its source (transition method, assignment, forced,
  unguarded, let through by the lenient mode or a handler), exposed on both events, so audit logs can
  tell an admin override from a bug.
- **Shared exception type:** a `StateMachineException` interface on every package exception, so all of
  them can be caught, mapped or left out of reports in one place. Invalid input values (wrong type,
  unknown value) will then throw one package exception instead of `InvalidArgumentException`,
  `ValueError` and `TypeError`.
- **More hooks:** observer methods (`transitioning`, `transitioned`) and an optional guard class per
  state machine, resolved through the container.
- **Tooling:** `state-machine:list` and `state-machine:validate` commands that check the declared state
  machines (initial state, reachable states, the `HasStateMachines` trait) before runtime, and a
  Mermaid export of the graph.
- **Negative scopes:** `whereNotState()` and `whereNotInStates()`.
- **Authorizing regular transitions:** an optional gate ability per state machine for regular
  transitions, like `forceAbility` for forced ones.
- **A dedicated exception for unknown state values**, carrying the model, its key and the value, so
  the row that breaks after an enum case was removed can be found.
- **Narrower `withoutGuards()`:** limit the callback to given model classes, e.g.
  `StateMachine::withoutGuards(fn () => ..., Order::class)`.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

MIT. See [LICENSE](LICENSE).

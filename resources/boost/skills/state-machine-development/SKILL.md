---
name: state-machine-development
description: "Use when working with gletscherphoenix/state-machine, enum based state machines for Eloquent model attributes. Trigger when defining or changing status or state enums that implement HasTransitions or GuardsTransitions, declaring #[IsStateMachine] on models with the HasStateMachines trait, changing states with transitionTo(), tryTransitionTo(), forceTransitionTo(), mayTransitionTo(), their per-attribute magic methods such as transitionStatusTo(), or availableTransitions(), validating state input with the AllowedTransition rule, listening to StateTransitioning or StateTransitioned events, creating models in later states in factories, seeders or tests, choosing an assignment mode (StateMachineMode Default, Relaxed, Strict), or handling InvalidStateTransition, StaleStateTransition and DirectAssignmentNotAllowed. Do not trigger for unrelated enums or other state machine packages."
license: MIT
metadata:
  author: Gletscherphönix
---

# State machines for Eloquent attributes

This skill holds the rules to follow. Details, edge cases and longer examples are in the package README: `vendor/gletscherphoenix/state-machine/README.md`. Read the named README section before relying on behavior not listed here.

All classes live under `Gletscherphoenix\StateMachine`. Every change of a state attribute made through Eloquent is checked: direct assignments (also `fill()`, `update()`, `create()`), transition methods and validation.

## Declare

```php
enum OrderStatus: string implements HasTransitions // Contracts\HasTransitions
{
    case Draft = 'draft';
    case Placed = 'placed';
    case Paid = 'paid';

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Placed],
            self::Placed => [self::Paid],
            self::Paid => [], // final
        };
    }
}

#[IsStateMachine(OrderStatus::class, 'status', initial: OrderStatus::Draft)] // Attributes\IsStateMachine
class Order extends Model
{
    use HasStateMachines; // Concerns\HasStateMachines, required
}
```

- Initial state required: `initial:` or a default in `$attributes`. Laravel 13's `defaults()` is not read.
- Never cast the state attribute in `$casts`/`casts()` (throws `LogicException`).
- Further arguments: `forceAbility:` or `allowForce:` (never both), `mode:` (`StateMachineMode`). README: "Declare the state machine on the model".

## Change the state

```php
$order->transitionTo(OrderStatus::Placed, metadata: ['reason' => $reason])->save(); // throws InvalidStateTransition
$order->tryTransitionTo(OrderStatus::Paid);   // bool, never throws
$order->mayTransitionTo(OrderStatus::Paid);   // bool, changes nothing
$order->availableTransitions();
$order->transitionPaymentStatusTo(PaymentStatus::Paid); // magic method = transitionTo($state, 'payment_status')
Order::query()->whereState(OrderStatus::Paid)->get();
```

- Prefer the transition methods. `transitionTo()` checks against the **current** value (chains); direct assignments in the default mode against the **original** value (no chaining).
- Keeping the current state is always allowed; `null` may only move to the initial state; clearing to `null` is rejected.
- Assignment modes (`mode:`): `Default` (original value), `Relaxed` (current value, chains), `Strict` (assignments that change the state throw `DirectAssignmentNotAllowed`). README: "Assignment modes".

## Authorization

Allowed transitions are not authorization: the package checks the graph, not who may move the state.

- Keep state columns out of `$fillable`; prefer `StateMachineMode::Strict` for models users edit.
- Authorize each transition (policy before `transitionTo()`, or a `StateTransitioning` listener). `AllowedTransition` validates the graph only.
- `forceAbility` is checked with the model first, so a policy method of the same name (and the policy's `before()`) wins over a `Gate::define()` closure. Define the ability in one place.
- Forced transitions (to a state not directly allowed) are for backoffice and support users correcting or resetting a state: use `forceAbility`. `allowForce: true` allows every caller, HTTP included. README: "State transitions are not authorization", "Forced transitions".

## Factories, seeders and tests

Creating a model in a later state is a checked transition. Use `StateMachine::withoutGuards(fn () => ...)` only in factories, seeders and test setup; it unguards everything inside the callback (observers, listeners, other models, `afterCreating()` callbacks), so keep the callback small. README: "Creating models in a later state".

```php
expect(fn () => $order->transitionTo(OrderStatus::Paid))->toThrow(InvalidStateTransition::class);
```

## Validation

- `new AllowedTransition($order, 'status')` (or `AllowedTransition::for($order, 'status')`) checks against the current value; use `->againstOriginal()` for input assigned with `update()`/`fill()`; `AllowedTransition(Order::class, 'status')` when creating.
- Input is not normalized: convert form input for int-backed enums (`$this->integer('priority')`). README: "Validation".

## Events

- `Events\StateTransitioning`: while saving, once per step; return `false` to cancel the save, `null` to go on. Transactional writes (history rows) belong here.
- `Events\StateTransitioned`: after commit, once per step (`model`, `attribute`, `from`, `to`, `forced`, `metadata`). Queued listeners get the model fresh, maybe in a later state: use `$event->to`, not `$event->model->status`; keep metadata serializable. README: "Events".

## Configuration

"Strict" only means `StateMachineMode::Strict`. Invalid transitions are handled globally: they throw by default. Keep that in every environment.

- `StateMachine::preventInvalidTransitions(false)` (lenient: log and save invalid transitions) only as a temporary aid for legacy code.
- A handler from `StateMachine::handleInvalidTransitionUsing()` must end with `throw $exception;`; a handler that returns lets the invalid transition through.
- `StateMachine::preventStaleTransitions()` refuses transitions whose stored state changed since loading (`StaleStateTransition`); save inside `DB::transaction()`. README: "Handling invalid transitions", "Concurrent transitions".

## Common mistakes

- Casting the state attribute, or forgetting the initial state.
- Creating models in a later state without `withoutGuards()` in factories or tests, or using `withoutGuards()`, query builder writes or `setRawAttributes()` in application code (none are checked).
- Assigning twice before one save to walk through states (only relaxed allows it); chain `transitionTo()` instead.
- Assigning a new state to a strict state machine, also through `update($request->validated())`.
- State columns in `$fillable`; treating `AllowedTransition` as authorization.
- A custom invalid-transition handler that only reports.
- Changing a state in a `saving` listener or observer: `StateTransitioning` was already dispatched, so the step cannot be cancelled. Change states before `save()`.
- Removing or renaming an enum case before migrating the stored values: every read of such a row throws a `ValueError`.
- Assigning unvalidated request input: an unknown value throws a `ValueError` (500), not a validation error.
- Validating with the default rule, then assigning with `update()` on a model with an unsaved state change; use `againstOriginal()`.

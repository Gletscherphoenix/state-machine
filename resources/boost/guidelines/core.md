# State Machine (gletscherphoenix/state-machine)

Enum based state machines for Eloquent model attributes. Activate the `state-machine-development` skill when you define, change, validate or test state machines.

- States are a backed enum implementing `Gletscherphoenix\StateMachine\Contracts\HasTransitions` (`allowedTransitions(): array`). A state with no allowed transitions is final.
- A model declares a state machine with `#[IsStateMachine(OrderStatus::class, 'status', initial: OrderStatus::Draft)]` and `use HasStateMachines;`.

```php
#[IsStateMachine(OrderStatus::class, 'status', initial: OrderStatus::Draft)]
class Order extends Model
{
    use HasStateMachines;
}
```

## Rules

- Every state machine needs an initial state: `initial:` on the attribute or a default in `$attributes`. Laravel 13's `defaults()` is not read.
- A model with `#[IsStateMachine]` must use `HasStateMachines`; without the trait a `LogicException` is thrown.
- Never cast the state attribute in `$casts` or `casts()`. The package casts it; an own cast throws a `LogicException`.
- Change states with `transitionTo()` (throws `InvalidStateTransition`), `tryTransitionTo()` (returns bool) and check with `mayTransitionTo()` / `availableTransitions()`. Each state machine also has magic methods named after its attribute: `transitionStatusTo($state)` is `transitionTo($state, 'status')`, likewise `tryTransition…To()`, `forceTransition…To()` and `mayTransition…To()`. Direct assignments, `fill()`, `update()` and `create()` are checked too, against the original (saved) value, not the current one.
- Check the state machine's `mode:` (`StateMachineMode`) before assigning states directly: `Default` checks assignments against the original value, `Relaxed` against the current value like `transitionTo()` (they chain), `Strict` refuses every assignment that changes the state (`DirectAssignmentNotAllowed`); there, change states only with the transition methods.
- Factories and seeders that create models in a later state wrap the work in `StateMachine::withoutGuards(fn () => ...)`. Do not bypass the checks in application code.
- Allowed transitions are not authorization: the package checks the graph, not who may move the state. Keep state columns out of `$fillable`, prefer `StateMachineMode::Strict` for models users edit, and authorize every transition (policy before `transitionTo()`, or a `StateTransitioning` listener). `AllowedTransition` validates the graph only.
- Validate state input with `new AllowedTransition($model, 'status')` (or `AllowedTransition(Order::class, 'status')` when creating). Use `->againstOriginal()` when the input is assigned with `update()`/`fill()`.
- Int-backed enums: form input is a string, so convert it (`$this->integer('priority')`) before validating and assigning.
- Query builder writes (`Model::query()->update()`, `insert()`, `upsert()`, `DB::table()`) and `setRawAttributes()` are not guarded.
- Keep invalid transitions throwing in every environment. Do not call `StateMachine::preventInvalidTransitions(false)` (lenient: invalid transitions are logged and saved) except as a temporary aid while cleaning up legacy code. A custom handler from `StateMachine::handleInvalidTransitionUsing()` must end with `throw` unless the transition is meant to go through.
- React to transitions with the `StateTransitioning` (return `false` to cancel the save) and `StateTransitioned` (after commit) events instead of model observers on the state column.

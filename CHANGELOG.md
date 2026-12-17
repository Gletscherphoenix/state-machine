# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the package uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

No version has been tagged yet; the package is only available as `dev-main`. Breaking changes are
possible until 1.0.0.

### Added

- Enum based state machines for Eloquent attributes (`#[IsStateMachine]`, `HasStateMachines`), inherited by model subclasses. A model that declares `#[IsStateMachine]` without using the `HasStateMachines` trait throws a `LogicException`.
- Required initial states (`initial:` or a default in `$attributes`) and `StateMachine::withoutGuards()`.
- Assignment modes per state machine (`mode:` on `#[IsStateMachine]`, `StateMachineMode`): `Default`, `Relaxed` (direct assignments are checked against the current state like `transitionTo()` and chain) and `Strict` (direct assignments must not change the state; they throw `DirectAssignmentNotAllowed`).
- `transitionTo()`, `tryTransitionTo()`, `forceTransitionTo()` (with metadata), `mayTransitionTo()` and `availableTransitions()` on models.
- `whereState()` and `whereInStates()` query scopes.
- Magic methods per state machine, e.g. `transitionStatusTo()`, `tryTransitionPaymentStatusTo()`, `forceTransition…To()` and `mayTransition…To()`, documented automatically by barryvdh/laravel-ide-helper through a model hook. PHP checks their arguments: unknown named arguments throw an `Error`, a missing state an `ArgumentCountError`.
- Forced transitions only where allowed: through a gate ability (`forceAbility`) or `allowForce`, never both. A forced transition is any step the enum does not allow directly.
- `AllowedTransition` validation rule with English and German messages, publishable, with `againstOriginal()` and the fluent constructor `AllowedTransition::for($model, $attribute)`.
- `StateTransitioning` event (cancels the save) and `GuardsTransitions` for conditions on the model.
- `StateTransitioned` event, one per step, dispatched after the commit.
- Both events serialize their model, carry a `forced` flag and are generic over the state enum (`StateTransitioned<OrderStatus>`); `from` and `to` are typed as `?HasTransitions`.
- Throwing (default) and lenient (log) handling of invalid transitions plus a custom invalid-transition handler that gets the `InvalidStateTransition` (with its transition source).
- Opt-in protection against stale concurrent transitions (`StateMachine::preventStaleTransitions()`).
- `StateMachine::preventsInvalidTransitions()`, `StateMachine::preventsStaleTransitions()` and `StateMachine::definitionsFor()` (with `StateMachineDefinition::$mode`) to read the configuration and the declared state machines.
- 409 Conflict rendering for `InvalidStateTransition` and `StaleStateTransition`.
- Laravel Boost guideline and `state-machine-development` skill for AI agents.

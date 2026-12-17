# Review findings: gletscherphoenix/state-machine

Date: 2026-12-16 · Reviewed state: branch `pre-release-main-history` at `350fbac`

## Scope and method

Reviewed every file in `src/`, `README.md`, `CHANGELOG.md`, the Laravel Boost guideline and skill
(`resources/boost/`), `lang/`, `composer.json`, the tooling configuration (PHPStan, Rector, Pint,
`.gitattributes`, `testbench.yaml`), the Forgejo CI workflows, the workbench app and the test suite.

Two findings that came from reading the code were confirmed by running code:

- **P1**: a throwaway Pest test, deleted afterwards, confirmed both cases.
- **P4**: confirmed by reading `Illuminate\Auth\Access\Gate::resolveAuthCallback()`.

Line numbers refer to the reviewed commit.

### Severity

| Severity   | Meaning                                                                                       |
|------------|-----------------------------------------------------------------------------------------------|
| **High**   | Real risk of damage or abuse under realistic conditions. Fix before a public release.         |
| **Medium** | A design or robustness issue that will cost time or cause bugs as the package grows.          |
| **Low**    | A local improvement. Worth doing when touching the code anyway.                               |
| **Nit**    | Cosmetic, or a matter of taste.                                                               |

## Summary

| ID | Finding | Severity | Actions taken |
|----|---------|----------|---------------|
| S1 | A custom handler that returns lets the invalid transition through; the README example does exactly that | High | Documented: behavior kept (letting through is the handler's purpose); README/skill examples rethrow, caution box added |
| S2 | The README recommends switching off the transition guard in production | High | Documented: throwing recommended everywhere; lenient mode described as temporary migration aid with warning |
| S3 | The docs do not say that allowed transitions are not authorization | Medium | Documented: new section 'State transitions are not authorization' (README, guideline, skill); per-machine ability for regular transitions added to planned features (see E-commits) |
| S4 | `allowForce: true` skips authorization for every caller | Low | Documented: forced transitions described as backoffice/support tool behind forceAbility; warning that allowForce allows every caller (no code change, by decision) |
| S5 | An application key is committed in `testbench.yaml` | Nit | Done: APP_KEY marked as non-secret workbench dummy in testbench.yaml |
| M1 | CI tests only SQLite, but several code paths depend on the database driver | Medium | Documented: README states CI tests SQLite only; driver-dependent paths untested (CI jobs skipped for now) |
| M2 | The composer constraint promises more than CI tests | Medium | Skipped: not done, by decision |
| M3 | The documentation exists three times and will drift | Low | Done: skill condensed to rules, links README sections for details (no consistency test, by decision) |
| M4 | Magic-method arguments are type-checked by hand | Low | Done: magic methods forward through closures with the real signature, PHP checks types and named arguments; only the string-key check of metadata stays by hand |
| M5 | Over-long docblock lines | Nit | Done: over-long docblock and README lines wrapped (also the other docblocks over ~110 chars) |
| E1 | Configuration is global only | Medium | Planned: listed under 'Planned features' in the README |
| E2 | Events do not say how a step happened | Medium | Planned: listed under 'Planned features' in the README |
| E3 | No shared exception type | Low | Planned: listed under 'Planned features' in the README (also covers D4 and I5) |
| E4 | Few ways to attach behavior to transitions | Low | Planned: listed under 'Planned features' in the README |
| E5 | No tooling around declared state machines | Low | Planned: listed under 'Planned features' in the README (validation command also covers P2) |
| E6 | Missing negative scopes | Nit | Planned: listed under 'Planned features' in the README |
| D1 | `StateMachineGuard` has too many responsibilities | Medium | Done: guard split into StateMachineResolver, TransitionChecker, TransitionJournal, StaleTransitionClaimer, TransitionAnnouncer and assignment policies (D5); StateMachineGuard is a thin facade |
| D2 | Service location instead of injection | Low | Partially done: dispatcher from Eloquent, gate check in the guard; gate and logger resolved per call on purpose ([follow-up](#d2-follow-up)) |
| D3 | The check-and-report logic is duplicated | Low | Done: single guard() helper for check-and-report |
| D4 | The 409 exceptions duplicate each other | Low | Skipped: follows with E3 (shared exception type) |
| D5 | Modes are dispatched with a `match` | Low | Done: one AssignmentPolicy class per mode (src/AssignmentPolicies), chosen through StateMachineMode::policy() (@internal) |
| D6 | The magic-method mapping is stringly typed | Low | Done: internal TransitionMethod enum (method name, magic name, return type, metadata) used by definition, trait and IDE hook |
| I1 | "Strict" means two different things | Medium | Done: 'strict' only names StateMachineMode::Strict; global setting documented as throwing (default) or lenient handling |
| I2 | `forced` does not mean "made with `forceTransitionTo()`" | Low | Rechecked: correct under the forced-transition definition, no rename; definition documented ([recheck](#i2-recheck)) |
| I3 | No getter for stale-transition prevention | Low | Done: StateMachine::preventsStaleTransitions() added with test |
| I4 | Public types are wider than the internal ones | Low | Done: events and 409 exceptions expose ?HasTransitions; events generic over the state enum; method parameters stay BackedEnum |
| I5 | Bad input throws three different exceptions | Low | Skipped: follows with E3 (one package exception for invalid input) |
| I6 | The workbench contradicts the README on history rows | Low | Skipped for now |
| I7 | Small inconsistencies | Nit | Done: SerializesModels on StateTransitioning, TransitionSource::Assignment docblock covers strict mode, StateMachine resolves every service through the container |
| A1 | Global mutable singletons hold configuration and per-model state | Medium | Rechecked: still open, state now isolated in four singletons ([recheck](#a1-recheck)) |
| A2 | The stale-transition claim can persist a state partially | Medium | Skipped for now |
| A3 | Correctness depends on Eloquent internals | Medium | Partially done: regression test per Eloquent assumption and the assumptions documented in StateMachineCast; lowest-version CI skipped with M2 |
| A4 | `StateMachineDefinition` mixes public API and internal behavior | Medium | Rechecked: still open, D1 eases moving the behavior out ([recheck](#a4-recheck)) |
| A5 | The step journal lives outside the model | Low | Rechecked: still open, journal now isolated in TransitionJournal ([recheck](#a5-recheck)) |
| A6 | The trait's `__call()` is intrusive and costly | Low | Skipped for now |
| L1 | Exceptions that render as 409 are still reported | Low | Documented: README explains why both 409 exceptions are reported and shows dontReport() |
| L2 | Symfony components are used but not required | Low | Done: symfony/http-foundation and symfony/http-kernel (^7.2 or ^8.0) required |
| L3 | No observable model events | Low | Skipped for now |
| L4 | Small convention gaps | Nit | Partially done: #[Scope] and AllowedTransition::for(); Dispatchable skipped (Foundation class) ([follow-up](#l4-follow-up)) |
| P1 | The default mode throws when the current unsaved state is assigned again, and drops metadata | Medium | Done: re-assigning the current state returns early and keeps the steps; regression tests for both cases |
| P2 | `#[IsStateMachine]` without the trait does nothing, without error | Medium | Done: DefinitionRegistry throws LogicException for declarations without the trait; validation command moved to planned features (E5) |
| P3 | Unknown values throw `ValueError`, for reads and for input | Medium | Documented: migrate data before removing or renaming a case; ValueError on read and unvalidated input; dedicated exception added to planned features |
| P4 | A model policy can take over the `forceAbility` gate | Low | Documented: policy method (and before()) takes over the forceAbility; policy variant shown |
| P5 | `replicate()` creates a copy in a later state without a check | Low | Documented: replicate() listed under 'What is not guarded' with a reset example |
| P6 | Queued `StateTransitioned` listeners see a fresh model and need serializable metadata | Low | Documented: queued listeners compare against $event->to and need serializable metadata |
| P7 | `withoutGuards()` unguards everything inside the callback | Low | Documented: withoutGuards() scope warning; narrowing to model classes added to planned features |
| P8 | State changes in a later `saving` listener are not announced | Low | Documented: change states before save(), not in saving listeners or observers |

### Fix before a public release

- **S1**: A custom invalid-transition handler that returns lets the transition through, and the README's own example does exactly that.
- **S2**: The README recommends switching off the transition guard in production.

### Next in line

- **P1**: The default mode throws, and drops metadata, when the current unsaved state is assigned again. This contradicts the documented rules.
- **S3**: The docs do not say that allowed transitions are not authorization.
- **A2**: The stale-transition claim can persist a state partially.

---

## Security

### S1: A custom handler that returns lets the invalid transition through; the README example does exactly that

- **Severity:** High
- **Where:** `src/InvalidTransitionReporter.php:58-62`, `src/StateMachine.php:36-46`, `README.md:414-424`, `resources/boost/skills/state-machine-development/SKILL.md` (Configuration)
- **Problem:** When a handler is set with `StateMachine::handleInvalidTransitionUsing()`, the reporter calls it and returns. Whether the transition is blocked therefore depends on whether the handler throws. The example in the README and the skill is `function (InvalidStateTransition $exception): void { report($exception); }`. That handler only reports, so every invalid transition goes through, while the package still counts as being in its "throwing" mode (`preventsInvalidTransitions()` returns `true`).
- **Impact:** Copying the documented example turns the guard into logging only, without warning. Under realistic conditions (an app that only wants invalid transitions in Sentry or Flare), forbidden state changes are persisted, for example `shipped` back to `draft`. AI agents get the same example from the Boost skill.
- **Recommendation:** Make blocking independent of the handler. After the handler returns, throw anyway, unless the handler explicitly allows the transition (for example by returning `true`, or by a separate `letThrough` flag or method). At minimum, change the example to `report($exception); throw $exception;` and add a warning box saying that a handler that returns lets the transition through.

### S2: The README recommends switching off the transition guard in production

- **Severity:** High
- **Where:** `README.md:400-412`, Boost skill (Configuration: `StateMachine::preventInvalidTransitions(! app()->isProduction())`)
- **Problem:** The documented setup is `StateMachine::preventInvalidTransitions(! app()->isProduction())`. In production, invalid transitions are then only logged and are persisted. The API mirrors `Model::preventLazyLoading()`, but the risks differ: lazy loading only costs performance, while an invalid transition corrupts business state (a refunded order is shipped, a rejected document is published).
- **Impact:** Production is exactly where the guard protects real data and where user input reaches the models. Apps that follow the recommendation have no state integrity in production. Combined with S3 (mass-assignable state), users can take any transition they like.
- **Recommendation:** Recommend throwing in every environment. Describe the lenient mode as a temporary migration aid (for example to discover legacy violations) with a clear warning. Keep the `preventLazyLoading` analogy for the API shape only, not for the recommended configuration.

### S3: The docs do not say that allowed transitions are not authorization

- **Severity:** Medium
- **Where:** `README.md` (Usage, Validation), `resources/boost/guidelines/core.md`, Boost skill; behavior in `src/StateMachineGuard.php:138-157`
- **Problem:** The package checks whether a transition is allowed by the graph, not whether the current user may make it. In the default mode, direct assignments through `fill()` and `update()` are accepted when the graph allows them. An app with the state column in `$fillable` (or `$guarded = []`, as in the workbench model) that calls `$order->update($request->validated())` lets every user who may edit the order take every allowed transition, for example `placed` to `paid` from a customer form. `AllowedTransition` validates the graph only, which strengthens the impression that the input is "safe".
- **Impact:** Privilege escalation in business workflows (marking an order as paid, approving your own content) in apps that rely on the package for "who may change the state".
- **Recommendation:** Add a "State transitions are not authorization" section. Keep state columns out of `$fillable`, prefer `StateMachineMode::Strict` for user-facing models, and authorize every transition with a policy or a `StateTransitioning` listener. Consider an optional per-machine ability (like `forceAbility`) for regular transitions.

### S4: `allowForce: true` skips authorization for every caller

- **Severity:** Low
- **Where:** `src/Concerns/HasStateMachines.php:137-141`, `src/Attributes/IsStateMachine.php:24`
- **Problem:** `allowForce` is documented for jobs and commands, but it allows `forceTransitionTo()` for every caller, HTTP controllers included. Nothing ties it to a context.
- **Impact:** A controller added later that forwards user input to `forceTransitionTo()` skips the graph without any authorization.
- **Recommendation:** Document the risk explicitly. Consider allowing `forceAbility` and a console or queue context together (for example: "gate in HTTP, allowed when running in console"), or a scoped `StateMachine::allowingForce(fn () => ...)` instead of a permanent flag.

### S5: An application key is committed in `testbench.yaml`

- **Severity:** Nit
- **Where:** `testbench.yaml:15`
- **Problem:** `APP_KEY="base64:..."` is committed. It is only used by the workbench, and the file is export-ignored, so it does not ship.
- **Impact:** None at runtime. Secret scanners (GitHub, GitGuardian, trufflehog) flag it and cause noise or blocked pushes.
- **Recommendation:** Generate the key when the workbench is built, or add a comment marking it as a non-secret dummy and allowlist it in the scanner.

---

## Maintainability

### M1: CI tests only SQLite, but several code paths depend on the database driver

- **Severity:** Medium
- **Where:** `.forgejo/workflows/tests.yml`, `tests/TestCase.php:30`; affected code in `src/StateMachineGuard.php:241-247` and `src/StateMachineDefinition.php:103-105`
- **Problem:** The stale-transition claim relies on the affected-row count of a conditional `UPDATE`, on `whereNull` for unset states, and on the raw original value matching the stored value. `fromStorage()` normalizes numeric strings because "some database drivers return integer columns as numeric strings". None of this runs against MySQL, MariaDB or PostgreSQL.
- **Impact:** Driver-specific regressions (affected-row semantics, type juggling of the raw original, numeric strings) reach users unnoticed. These are exactly the paths that make the concurrency guarantee.
- **Recommendation:** Add a CI job with MySQL and PostgreSQL service containers for at least the stale-transition and int-backed tests.

### M2: The composer constraint promises more than CI tests

- **Severity:** Medium
- **Where:** `composer.json` (`illuminate/*: ^12.0|^13.0`), `README.md:27-28`, `.forgejo/workflows/tests.yml`
- **Problem:** The README says only the current minor releases of Laravel 12 and 13 are supported, but composer accepts every release since `12.0.0`. CI always runs `composer update` (highest versions) and has no `--prefer-lowest` job.
- **Impact:** Users on an older 12.x release install the package without warning and may hit Eloquent behavior the package relies on (see A3). Bug reports for versions that are "allowed but not supported" are expected.
- **Recommendation:** Either raise the lower bounds to the minor releases actually tested (for example `^12.40|^13.0`), or add a `prefer-lowest` matrix entry and keep the wide constraint.

### M3: The documentation exists three times and will drift

- **Severity:** Low
- **Where:** `README.md`, `resources/boost/guidelines/core.md`, `resources/boost/skills/state-machine-development/SKILL.md`, `tests/Unit/BoostResourcesTest.php`
- **Problem:** Every user-facing change has to be described in three places. The test only checks the guideline heading and the skill frontmatter. The duplication already shows: the examples for S1 and S2 appear in both the README and the skill.
- **Impact:** Contradicting docs, especially for AI agents, which follow the skill literally.
- **Recommendation:** Keep the skill as a compact, focused document and let it link to the README for details. Alternatively, add a test that checks key facts (exception names, method names, mode names) exist in all three files.

### M4: Magic-method arguments are type-checked by hand

- **Severity:** Low
- **Where:** `src/Concerns/HasStateMachines.php:237-261`
- **Problem:** `magicTransitionArguments()` re-implements PHP's argument handling (positional or named, type errors, string keys) with hand-written `TypeError` messages. Unknown named arguments are silently ignored, and extra positional arguments too.
- **Impact:** More code to maintain, and it behaves slightly differently from a real method call (`transitionStatusTo(state: $s, metadta: [...])` with the typo passes without error).
- **Recommendation:** Forward with `$this->{$transitionMethod}(...[...$parameters, 'attribute' => $definition->attribute])`, or use a small closure with the real signature, so PHP does the checking.

### M5: Over-long docblock lines

- **Severity:** Nit
- **Where:** `src/Concerns/HasStateMachines.php:173`, `src/Events/StateTransitioned.php:14`, `README.md:510`
- **Problem:** Single lines are much longer than the wrapping used everywhere else.
- **Recommendation:** Wrap them like the surrounding docblocks.

---

## Extensibility

### E1: Configuration is global only

- **Severity:** Medium
- **Where:** `src/StateMachine.php`, `src/InvalidTransitionReporter.php`, `src/StateMachineGuard.php:45,218-221`
- **Problem:** Throwing or logging, the custom handler and stale-transition prevention apply to every state machine of every model. `#[IsStateMachine]` can choose the assignment mode, but none of these.
- **Impact:** Apps with one critical machine (payments) and one tolerant machine (UI workflow) cannot configure them differently. Teams switch something off globally, see S2.
- **Recommendation:** Add per-machine options to `#[IsStateMachine]` (for example `preventStale: true`, `onInvalid: ...`) that override the global defaults.

### E2: Events do not say how a step happened

- **Severity:** Medium
- **Where:** `src/StateMachineGuard.php:312-318`, `src/Events/StateTransitioned.php`, `src/Events/StateTransitioning.php`
- **Problem:** The only information is `forced`, computed afterwards as "the enum does not list this step". The event cannot tell a transition method from a direct assignment, a `forceTransitionTo()` from a step under `withoutGuards()`, or an intentional override from a bug that the lenient mode let through.
- **Impact:** Audit logs, which the README suggests as a use case, cannot answer "was this an admin override or a bug?".
- **Recommendation:** Record the source on each `TransitionStep` (`Transition`, `Assignment`, `Forced`, `Unguarded`, `LetThrough`) and expose it on both events, extending the existing `TransitionSource` enum.

### E3: No shared exception type

- **Severity:** Low
- **Where:** `src/Exceptions/*`
- **Problem:** The package exceptions extend `RuntimeException`, `LogicException` and `InvalidArgumentException` without a common interface.
- **Impact:** Users cannot catch or map "any state machine error" in one place (`$exceptions->map(...)`, `dontReport`).
- **Recommendation:** Add a marker interface `Gletscherphoenix\StateMachine\Exceptions\StateMachineException` and implement it in every package exception. This is backward compatible.

### E4: Few ways to attach behavior to transitions

- **Severity:** Low
- **Where:** `src/Contracts/GuardsTransitions.php`, `src/Concerns/HasStateMachines.php:68-83`
- **Problem:** Conditions live either in the enum (`GuardsTransitions`, where dependency injection is only possible through the container) or in global event listeners that have to filter by model, attribute, from and to. There are no per-transition hooks (on enter or exit of a state) and no observer methods.
- **Impact:** Larger apps end up with big listener `match` statements, or enums that resolve services from the container.
- **Recommendation:** Support observer methods (see L3), and optionally a per-machine guard class referenced in `#[IsStateMachine]` and resolved through the container.

### E5: No tooling around declared state machines

- **Severity:** Low
- **Where:** package level
- **Problem:** There is no artisan command to list or validate the declared machines (initial state, reachable states, missing trait), and no graph export (Mermaid, DOT).
- **Impact:** Configuration errors only appear at runtime (see P2). Workflows are hard to review or document.
- **Recommendation:** Add a `state-machine:list` or `state-machine:validate` command (it could also catch P2) and a Mermaid export.

### E6: Missing negative scopes

- **Severity:** Nit
- **Where:** `src/Concerns/HasStateMachines.php:204-226`
- **Problem:** There are `whereState()` and `whereInStates()`, but no `whereNotState()` or `whereNotInStates()`.
- **Recommendation:** Add them with the same resolution logic.

---

## SOLID and DRY

### D1: `StateMachineGuard` has too many responsibilities

- **Severity:** Medium
- **Where:** `src/StateMachineGuard.php` (446 lines)
- **Problem:** One class resolves machines from attributes or states, applies the assignment policy of three modes, keeps the step journal (two WeakMaps and a write-key array), runs the stale-transition claim, dispatches both events and holds configuration (`preventsStaleTransitions`, `unguardedDepth`).
- **Impact:** Every feature (a new mode, a new event field, per-machine configuration) touches the same class, and its state is hard to test in isolation. The single-responsibility principle is clearly violated.
- **Recommendation:** Split the class into a `StateMachineResolver`, an `AssignmentPolicy` per mode (see D5), a `TransitionJournal` (steps and inserting), a `StaleTransitionClaimer` and a `TransitionAnnouncer`. `StateMachineGuard` can stay as a thin facade over them.

### D2: Service location instead of injection

- **Severity:** Low
- **Where:** `src/StateMachineGuard.php:67-70,265,283`, `src/StateMachine.php`, `src/Casts/StateMachineCast.php`, `src/Rules/AllowedTransition.php:47`, `src/Concerns/HasStateMachines.php:15,138`, `src/InvalidTransitionReporter.php:11,53`, `src/Exceptions/*::render()`
- **Problem:** Collaborators are fetched through `StateMachineGuard::instance()`, `Container::getInstance()->make(...)` (the event dispatcher on every save) and the `Gate` and `Log` facades.
- **Impact:** Hidden dependencies make the guard hard to unit-test, and Octane-related state issues harder to see (see A1).
- **Recommendation:** Inject `Dispatcher`, `Gate` and `LoggerInterface` into the services. Keep service location only at the boundaries Eloquent dictates (the trait and the cast).

### D3: The check-and-report logic is duplicated

- **Severity:** Low
- **Where:** `src/StateMachineGuard.php:188,353,367` (and the `unguardedDepth` checks at 388)
- **Problem:** "If not unguarded and not allowed, report" is written out three times, with only the starting state and the source changing.
- **Recommendation:** Extract `guard(Model, Definition, ?from, ?to, TransitionSource): void`.

### D4: The 409 exceptions duplicate each other

- **Severity:** Low
- **Where:** `src/Exceptions/InvalidStateTransition.php`, `src/Exceptions/StaleStateTransition.php`
- **Problem:** Same properties, nearly the same message construction, and identical `render()` apart from the text.
- **Recommendation:** Use a shared trait (`RendersAsConflict`) or an abstract base class for the properties and the rendering.

### D5: Modes are dispatched with a `match`

- **Severity:** Low
- **Where:** `src/StateMachineGuard.php:150-154,349-401`
- **Problem:** Each mode is a private method of the guard, chosen by `match`. A new mode means editing the guard (open/closed principle). `assignStrictly()` already delegates to the other two modes.
- **Recommendation:** Use one strategy class per mode, resolved from `StateMachineMode` (for example `StateMachineMode::policy()`).

### D6: The magic-method mapping is stringly typed

- **Severity:** Low
- **Where:** `src/StateMachineDefinition.php:122-132`, `src/Concerns/HasStateMachines.php:56-61`, `src/IdeHelper/StateMachineModelHook.php:31-33`
- **Problem:** `magicMethods()` returns method names as strings. `__call()` maps them back with a `match`, and the IDE helper hook re-derives return types and parameters with `in_array` on the same strings.
- **Impact:** Adding or renaming a transition method needs changes in three places that the compiler cannot connect.
- **Recommendation:** Add an internal `TransitionMethod` enum holding the prefix, the target method, the return type and whether it takes metadata, used by all three.

---

## Inconsistencies

### I1: "Strict" means two different things

- **Severity:** Medium
- **Where:** `README.md:18,164-198,400-424`, `CHANGELOG.md` (1.0.0: "Strict (throw) and lenient (log) modes"), `src/StateMachineMode.php`, Boost skill
- **Problem:** "Strict mode" means throwing on invalid transitions (as opposed to lenient logging) and also `StateMachineMode::Strict` (no direct assignments). The README even says "`DirectAssignmentNotAllowed` ... is thrown in lenient mode as well", which mixes both.
- **Impact:** Confuses readers and AI agents ("enable strict mode" is ambiguous) and invites wrong configuration.
- **Recommendation:** Rename the global behavior in the docs (for example "throwing / logging invalid transitions"), and keep "strict" for `StateMachineMode::Strict` only.

### I2: `forced` does not mean "made with `forceTransitionTo()`"

- **Severity:** Low
- **Where:** `src/StateMachineGuard.php:316`, `src/Events/StateTransitioned.php`
- **Problem:** `forced` is `true` when the enum does not list the step. A `forceTransitionTo()` to a state the enum allows reports `forced: false`, while a step the lenient mode let through reports `forced: true`.
- **Recommendation:** Rename it (for example `outsideGraph`), or derive it from the source recorded per step (see E2).

### I3: No getter for stale-transition prevention

- **Severity:** Low
- **Where:** `src/StateMachine.php:53-56`
- **Problem:** `preventInvalidTransitions()` has the getter `preventsInvalidTransitions()`. `preventStaleTransitions()` has none.
- **Recommendation:** Add `StateMachine::preventsStaleTransitions(): bool`.

### I4: Public types are wider than the internal ones

- **Severity:** Low
- **Where:** `src/Concerns/HasStateMachines.php` (`BackedEnum $state`), `src/Events/*` (`?BackedEnum $from/$to`), `src/Exceptions/*`
- **Problem:** Internally every state is a `HasTransitions`. The public methods, events and exceptions declare `BackedEnum`.
- **Impact:** Listeners and handlers lose type information. PHPStan users must narrow types themselves.
- **Recommendation:** Use `HasTransitions` in the public signatures (allowed in a minor release for properties and return types; accepted parameter types should stay wide or be widened through generics). Add `@template` generics for the enum in the events.

### I5: Bad input throws three different exceptions

- **Severity:** Low
- **Where:** `src/StateMachineGuard.php:140-142` (`InvalidArgumentException`), `src/StateMachineDefinition.php:111` (`ValueError`), `src/Concerns/HasStateMachines.php:242-255` (`TypeError`)
- **Problem:** A wrong type, an unknown backing value and a wrong magic-method argument are reported with three unrelated exception types.
- **Recommendation:** Throw one package exception (for example `InvalidState`, implementing E3's interface) for invalid input values. Keep `TypeError` only where PHP itself would throw it.

### I6: The workbench contradicts the README on history rows

- **Severity:** Low
- **Where:** `workbench/app/Listeners/RecordOrderTransition.php`, `README.md:376-379`
- **Problem:** The README says writes that must be part of the save's transaction (it names a history row) belong in a `StateTransitioning` listener or an observer. The workbench writes the history row in a `StateTransitioned` listener, after the commit.
- **Recommendation:** Move the workbench listener to `StateTransitioning`, or explain why after-commit is fine there.

### I7: Small inconsistencies

- **Severity:** Nit
- **Where:** `src/Events/StateTransitioning.php` versus `StateTransitioned.php`; `src/TransitionSource.php:13-15`; `src/StateMachine.php:55,69,80,85`
- **Problem:**
  - Only `StateTransitioned` uses `SerializesModels`.
  - The `TransitionSource::Assignment` docblock does not mention the strict mode.
  - `StateMachine` resolves services through both `StateMachineGuard::instance()` and `Container::getInstance()->make()`.
- **Recommendation:** Align these when touching the files.

---

## Architecture

### A1: Global mutable singletons hold configuration and per-model state

- **Severity:** Medium
- **Where:** `src/StateMachineServiceProvider.php:21-23`, `src/StateMachineGuard.php:36-57`, `src/InvalidTransitionReporter.php:21-26`
- **Problem:** The container singletons hold global configuration (throwing or logging, the handler, stale prevention), the `withoutGuards()` depth and the per-model journal (WeakMaps, write keys based on `spl_object_id`).
- **Impact:** Under Octane, Swoole or long-running queue workers, a toggle made at runtime (for example `preventInvalidTransitions(false)` in a single job) leaks into every later request or job of that worker. Test isolation only works because Testbench rebuilds the container for each test.
- **Recommendation:** Keep the configuration immutable after boot, or scope runtime toggles (`StateMachine::lenient(fn () => ...)`, as `withoutGuards()` already does). Document Octane behavior. Consider keeping the per-model journal on the model itself (see A5).

### A2: The stale-transition claim can persist a state partially

- **Severity:** Medium
- **Where:** `src/StateMachineGuard.php:230-249`, `src/Concerns/HasStateMachines.php:76-78`
- **Problem:** With `preventStaleTransitions()`, each changed state is written by its own conditional `UPDATE` in the `updating` event, before Eloquent's update. Nothing wraps these statements in a transaction. Problems:
  - When a model has two changed state machines and the second claim fails, the first claim has already been persisted.
  - The same happens when a later `updating` listener returns `false`.
  - The same happens when the main `UPDATE` fails (constraint violation).

  The README asks users to save inside a transaction, but nothing enforces it.
- **Impact:** Inconsistent rows (state changed, other attributes not) under exactly the concurrent conditions the feature exists for. No `StateTransitioned` event is dispatched for the persisted state.
- **Recommendation:** Either check `$model->getConnection()->transactionLevel() > 0` and throw a clear `LogicException` when it is 0, or include the state condition in Eloquent's own update (for example by overriding `setKeysForSaveQuery()` in the trait to add `where state = original`, then checking the affected rows). The second option needs no extra query and is atomic.

### A3: Correctness depends on Eloquent internals

- **Severity:** Medium
- **Where:** `src/Casts/StateMachineCast.php:22-25`, `src/Concerns/HasStateMachines.php:176-196`, `src/StateMachineGuard.php:299-304,435-440`
- **Problem:** The guarantees depend on undocumented details:
  - `withoutObjectCaching` keeps Eloquent from calling `set()` again.
  - `syncOriginal()` runs after `initializeTraits()` in the model constructor, so new models have the initial state as their original.
  - Every write goes through `setClassCastableAttribute()`.
  - `getRawOriginal()` reflects the loaded columns.
- **Impact:** A change in a Laravel minor release can silently weaken the guard (for example new models without an original, or `set()` called twice). Together with M2 (no lowest-version tests), such breaks are hard to notice.
- **Recommendation:** Add regression tests named after each Eloquent assumption so a framework change fails loudly. Run CI against the lowest supported and the latest minor (M2). Document the assumptions in `StateMachineCast`.

### A4: `StateMachineDefinition` mixes public API and internal behavior

- **Severity:** Medium
- **Where:** `src/StateMachineDefinition.php`
- **Problem:** The class is returned to users by `StateMachine::definitionsFor()`, and its properties are public API. Its methods (`coerce()`, `fromStorage()`, `allows()`, `magicMethods()`, `isOfBackingType()`) are public as well and marked `@internal` only in docblocks.
- **Impact:** Users will call `$definition->allows(...)`, the most useful method for admin UIs, and changing its signature becomes a breaking change in practice, against the README's promise of room to change the internals.
- **Recommendation:** Keep `StateMachineDefinition` a pure value object. Move the behavior into an internal class (for example `TransitionRules` built from a definition). Expose deliberately designed public queries instead, for example `allowedTransitionsFrom(state)`.

### A5: The step journal lives outside the model

- **Severity:** Low
- **Where:** `src/StateMachineGuard.php:30-43,57,442-445`
- **Problem:** Steps and metadata since the last save are kept in WeakMaps keyed by the model object. `clone`, `replicate()`, serializing a model (for example into a queued job before it is saved) and `refresh()` do not carry them. The code falls back to a single step without metadata.
- **Impact:** Metadata passed to `transitionTo()` is lost in these cases without warning.
- **Recommendation:** Document the limitation, or keep the journal in a non-persisted property set by the trait (copied with the model, but invisible to Eloquent).

### A6: The trait's `__call()` is intrusive and costly

- **Severity:** Low
- **Where:** `src/Concerns/HasStateMachines.php:46-66`, `src/StateMachineDefinition.php:122-132`
- **Problem:** Every call Eloquent forwards to the query builder on an instance passes through a loop over all definitions × 4 method names, with `Str::studly()` and `strcasecmp()`. Any other trait with `__call()` causes a fatal collision (documented, but easy to hit).
- **Recommendation:** Precompute a lowercase lookup map (method name → attribute and target) once per class in the `DefinitionRegistry` and do a single `isset()`. Consider declaring the magic methods through generated `@method` tags only, and offering `stateMachine('status')->transitionTo(...)` as an explicit API without magic.

---

## Laravel conventions

### L1: Exceptions that render as 409 are still reported

- **Severity:** Low
- **Where:** `src/Exceptions/InvalidStateTransition.php`, `src/Exceptions/StaleStateTransition.php`
- **Problem:** Both render as client errors (409 Conflict), but they are reported like server errors. Laravel does not report `HttpException`s by default. The README tells users to add them to `dontReport()` themselves.
- **Impact:** Double submits and stale forms fill logs and error trackers.
- **Recommendation:** Decide on a default. Either do not report when rendered over HTTP (`report(): bool` returning `false` in HTTP context), or document clearly why they are reported.

### L2: Symfony components are used but not required

- **Severity:** Low
- **Where:** `src/Exceptions/InvalidStateTransition.php:14-15`, `src/Exceptions/StaleStateTransition.php:13-14`, `composer.json`
- **Problem:** `Symfony\Component\HttpFoundation\Response` and `Symfony\Component\HttpKernel\Exception\ConflictHttpException` are used directly but only arrive transitively through `illuminate/http`. The project's own rule is to require every component `src/` uses.
- **Recommendation:** Add `symfony/http-foundation` and `symfony/http-kernel` (matching Laravel's constraints) to `require`.

### L3: No observable model events

- **Severity:** Low
- **Where:** `src/Concerns/HasStateMachines.php:68-83`
- **Problem:** Eloquent users expect observers (`OrderObserver::transitioned()`). The package only dispatches global events, so every listener has to filter by model class.
- **Recommendation:** Register `transitioning` and `transitioned` as observable events (`addObservableEvents()`), and fire them as model events next to the existing events.

### L4: Small convention gaps

- **Severity:** Nit
- **Where:** `src/Events/*`, `src/Concerns/HasStateMachines.php:204-226`, `src/Rules/AllowedTransition.php`
- **Problem:**
  - The events lack the `Dispatchable` trait (`StateTransitioned::dispatch(...)`).
  - The scopes use the `scopeX` prefix instead of the `#[Scope]` attribute available since Laravel 12.
  - The rule has no fluent constructor (for example `AllowedTransition::for($order, 'status')`).
- **Recommendation:** Adopt these when touching the files. None is required.

---

## Pitfalls for users

### P1: The default mode throws when the current unsaved state is assigned again, and drops metadata

- **Severity:** Medium
- **Where:** `src/StateMachineGuard.php:349-358`; contradicts `README.md:130-131`
- **Problem:** In the default mode, an assignment is checked against the original state, even when it only repeats the current state. Confirmed with a throwaway test:
  1. `transitionTo(PendingReview)->transitionTo(Approved)`, then `$item->status = Approved` throws `InvalidStateTransition` (checked as `none → approved`), even though the state does not change.
  2. `transitionTo(PendingReview, metadata: ['reason' => 'x'])`, then `$item->status = PendingReview` and `save()` dispatches `StateTransitioned` with empty metadata: the assignment replaced the recorded step.
- **Impact:** The common pattern "`transitionTo()` in a service, then `$model->update($request->validated())` with the unchanged status" throws for chained transitions, or silently loses the reason and causer of the audit entry. The README promises "Keeping the current state is always allowed."
- **Recommendation:** In `assignAgainstOriginal()`, return early when `$to === currentState()` (as `assignStrictly()` already does), keeping the recorded steps. Add both cases as regression tests.

### P2: `#[IsStateMachine]` without the trait does nothing, without error

- **Severity:** Medium
- **Where:** `src/DefinitionRegistry.php`, `src/StateMachine.php:78-81`
- **Problem:** A model that declares `#[IsStateMachine]` but forgets `use HasStateMachines` (or loses it in a refactor) has no cast, no guard and no initial state. `StateMachine::definitionsFor()` still returns the definition as if it were active.
- **Impact:** Users believe the column is guarded while every assignment is accepted.
- **Recommendation:** Throw in `DefinitionRegistry::definitionsFor()` (or `StateMachine::definitionsFor()`) when the class does not use the trait. Offer a validation command (E5) that scans the models.

### P3: Unknown values throw `ValueError`, for reads and for input

- **Severity:** Medium
- **Where:** `src/StateMachineDefinition.php:97-112`, `src/Casts/StateMachineCast.php:30-33`
- **Problem:** Two cases:
  - **Stored values:** a row with a value that is no longer an enum case (a case was removed or renamed, or a legacy import) throws `ValueError` every time the attribute is read, including `toArray()`, API resources and admin lists.
  - **Input:** assigning an unknown string from a request without validation causes a 500 response instead of a 422.
- **Impact:** Removing an enum case requires a data migration first, or whole pages break. This is not documented.
- **Recommendation:** Document "migrate data before removing a case". Consider a dedicated exception with the model key and the value (see I5), so the failing row can be found.

### P4: A model policy can take over the `forceAbility` gate

- **Severity:** Low
- **Where:** `src/Concerns/HasStateMachines.php:138`; Laravel `Gate::resolveAuthCallback()`
- **Problem:** The ability is called with the model as its first argument. If the model has a policy with a method named like the ability (`forceOrderStatus`), Laravel calls that method, after the policy's `before()`, instead of the closure from `Gate::define()`.
- **Impact:** An admin-bypass `before()` in the policy, or a policy method with a different meaning, decides forced transitions instead of the documented gate. Confirmed by reading the Gate source.
- **Recommendation:** Document that `forceAbility` can be (and maybe should be) a policy method. Show the policy variant in the README.

### P5: `replicate()` creates a copy in a later state without a check

- **Severity:** Low
- **Where:** behavior of `Model::replicate()` together with `src/StateMachineGuard.php:327-344`
- **Problem:** `replicate()` copies attributes with `setRawAttributes()`, which is not checked. Saving the copy inserts it in the original's state (for example `shipped`), and the only sign is a `StateTransitioned` event with `forced: true`.
- **Recommendation:** List `replicate()` under "What is not guarded", and suggest resetting the state, for example `$copy->transitionTo(...)` or `replicate()->forceFill([...])` inside `withoutGuards()` as intended.

### P6: Queued `StateTransitioned` listeners see a fresh model and need serializable metadata

- **Severity:** Low
- **Where:** `src/Events/StateTransitioned.php`
- **Problem:** Queued listeners get the model fresh from the database, so its state may already be later than `$event->to`. The metadata is serialized as is, so a closure or a resource in it breaks queueing.
- **Recommendation:** Document both: compare against `$event->to`, not `$event->model->status`, and keep metadata scalar or serializable.

### P7: `withoutGuards()` unguards everything inside the callback

- **Severity:** Low
- **Where:** `src/StateMachineGuard.php:207-216`
- **Problem:** The switch is global for the process while the callback runs. Observers, listeners and other models touched inside it (for example a factory's `afterCreating` that transitions related models) are unguarded too.
- **Recommendation:** Document the scope. Optionally allow narrowing it, for example `withoutGuards(fn () => ..., Order::class)`.

### P8: State changes in a later `saving` listener are not announced

- **Severity:** Low
- **Where:** `src/Concerns/HasStateMachines.php:70`
- **Problem:** `StateTransitioning` is dispatched from the package's own `saving` listener, which is registered at boot and runs before user observers. If a user's `saving` listener or observer then changes the state, that step was never announced, so it could not be cancelled, but it still appears in `StateTransitioned`.
- **Recommendation:** Document that state changes belong before `save()`, not in `saving` listeners. Alternatively, dispatch `StateTransitioning` as late as possible (`creating` / `updating`).

---

## Follow-up

Sections added while working off the findings: rechecks, partial fixes and new findings.

### D2 follow-up

- **Done:** the events go through the dispatcher Eloquent gives the model (`$model::getEventDispatcher()`), which is injected by Eloquent and replaced by `Event::fake()` and per request under Octane. The gate check moved from the trait into `StateMachineGuard::authorizeForce()`; the logger is a `Psr\Log\LoggerInterface` (`psr/log` is now required).
- **Not done, on purpose:** the gate and the logger are not constructor-injected. The services are container singletons that live for the whole process. An injected `Gate` would keep the gate (and user resolver) of the first request under Octane, and an injected logger or dispatcher would ignore `Log::spy()` or `Event::fake()` called after the package was first used. Both are resolved through `Container::getInstance()` when needed. Tests cover the faked dispatcher and the swapped logger.
- **Note:** this ties into A1. As long as configuration and journal live in process-wide singletons, collaborators that change per request cannot be injected into them.

### L4 follow-up

- **Done:** the scopes use `#[Scope]` (`whereState()`, `whereInStates()`), and the rule has the fluent constructor `AllowedTransition::for($order, 'status')`.
- **Not done:** the `Dispatchable` trait is `Illuminate\Foundation\Events\Dispatchable`. The package rules forbid Foundation classes in `src/` (the package requires `illuminate/*` components, not `laravel/framework`), so the events keep being dispatched with `event(new ...)` or `Event::dispatch(...)` in apps.

### I2 recheck

Rechecked against the definition the package uses from now on: a **forced transition** is every
transition to a state the current state does not allow directly, off the path (`shipped` → `draft`)
or further along it (`draft` → `paid`), however it was made.

Under that definition `forced` is named correctly. It describes the step, not the method:

- `forceTransitionTo()` to a state the enum allows is a regular step, so `forced: false` is right.
- A step let through by the lenient mode or a handler, or made under `withoutGuards()`, is off the
  graph, so `forced: true` is right.

**Result:** no rename. The definition is now spelled out in the README (Forced transitions, Events)
and in the docblocks of both events. Telling *how* a step was made (method, assignment, unguarded,
let through) stays with E2 (planned).

### A1 recheck

Rechecked after D1 split `StateMachineGuard` into services.

- The configuration now lives in `InvalidTransitionReporter` (throwing or lenient, handler) and
  `StaleTransitionClaimer` (stale-transition prevention), the `withoutGuards()` depth in
  `TransitionChecker`, the per-model journal in `TransitionJournal`. All four are container
  singletons.
- The split makes the mutable state easy to find, but does not change the risk: a runtime toggle in
  one job or request still leaks into every later one of the same Octane or queue worker process.
- D2 showed a second consequence: collaborators that change per request (gate, logger, faked
  dispatchers) cannot be injected into these singletons and are resolved when needed.

**Result:** still open. Next step when it is tackled: keep the configuration immutable after boot,
offer scoped toggles like `withoutGuards()` (e.g. `StateMachine::leniently(fn () => ...)`), and
document the Octane behavior.

### A4 recheck

Rechecked after D1.

- D1 moved behavior out of `StateMachineGuard`, not out of `StateMachineDefinition`. The definition
  still carries the public internal methods `coerce()`, `fromStorage()`, `allows()`,
  `magicMethods()` and `isOfBackingType()`, now used by the resolver, the checker, the journal, the
  assignment policies and the announcer.
- The split helps: those services are the natural owners of the behavior (an internal
  `TransitionRules` built from a definition could be injected next to them), so the move no longer
  touches one large class.

**Result:** still open. A public query such as `allowedTransitionsFrom(state)` for admin UIs should be
designed together with the move.

### A5 recheck

Rechecked after D1.

- The journal moved into `TransitionJournal`, but it is still a pair of `WeakMap`s (plus an array
  keyed by `spl_object_id`) outside the model. `clone`, `replicate()`, serialization and `refresh()`
  still lose the recorded steps and their metadata, and the save falls back to one step without
  metadata.
- Because the journal is now one small class behind a narrow interface (`recordStep()`,
  `replaceSteps()`, `persistedSteps()`, `forget()`), keeping it in a non-persisted property of the
  model instead would only change that class.

**Result:** still open, and not yet documented for users.

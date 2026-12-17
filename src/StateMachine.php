<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine;

use Gletscherphoenix\StateMachine\Attributes\IsStateMachine;
use Gletscherphoenix\StateMachine\Exceptions\InvalidStateTransition;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;

/**
 * Static entry point for the global state machine configuration, backed by container singletons
 * ({@see InvalidTransitionReporter}, {@see StaleTransitionClaimer}, {@see TransitionChecker},
 * {@see DefinitionRegistry}).
 *
 * Its API mirrors {@see Model::preventLazyLoading()}: with invalid transitions prevented (the
 * default), a violation throws {@see InvalidStateTransition} or calls the handler given to
 * {@see self::handleInvalidTransitionUsing()}. Without (lenient), it is logged as a warning and the
 * transition goes through. This global handling is independent of the per state machine
 * {@see StateMachineMode}.
 */
final class StateMachine
{
    /**
     * Throw on invalid transitions (true, the default) or only log them and let them through (false,
     * lenient). Keep the default in every environment; lenient is a temporary aid to find invalid
     * transitions in legacy code and saves every invalid transition.
     */
    public static function preventInvalidTransitions(bool $value = true): void
    {
        Container::getInstance()->make(InvalidTransitionReporter::class)->preventInvalidTransitions($value);
    }

    public static function preventsInvalidTransitions(): bool
    {
        return Container::getInstance()->make(InvalidTransitionReporter::class)->preventsInvalidTransitions();
    }

    /**
     * Replace the exception thrown for prevented invalid transitions. The handler receives the
     * {@see InvalidStateTransition} (model, attribute, from, to and source) and decides: a handler
     * that throws blocks the transition, a handler that returns lets it through and it is saved.
     * End the handler with a throw unless the transition is meant to go through. Pass null to
     * restore the exception.
     *
     * @param  (callable(InvalidStateTransition): void)|null  $handler
     */
    public static function handleInvalidTransitionUsing(?callable $handler): void
    {
        Container::getInstance()->make(InvalidTransitionReporter::class)->handleInvalidTransitionUsing($handler);
    }

    /**
     * Refuse to save a transition when the stored state changed since the model was loaded (optimistic
     * locking on the state column, off by default). Each changed state costs one extra conditional
     * update; save inside a database transaction so a later failure rolls it back.
     */
    public static function preventStaleTransitions(bool $value = true): void
    {
        Container::getInstance()->make(StaleTransitionClaimer::class)->preventStaleTransitions($value);
    }

    /**
     * Whether stale transitions are refused, see {@see self::preventStaleTransitions()}.
     */
    public static function preventsStaleTransitions(): bool
    {
        return Container::getInstance()->make(StaleTransitionClaimer::class)->preventsStaleTransitions();
    }

    /**
     * Run the callback without checking transitions, like {@see Model::unguarded()} for mass
     * assignment. Meant for factories and seeders that create models in a later state.
     *
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return TResult
     */
    public static function withoutGuards(callable $callback): mixed
    {
        return Container::getInstance()->make(TransitionChecker::class)->withoutGuards($callback);
    }

    /**
     * The state machines the model class declares through {@see IsStateMachine}, keyed by attribute.
     *
     * @param  class-string<Model>  $modelClass
     * @return array<string, StateMachineDefinition>
     */
    public static function definitionsFor(string $modelClass): array
    {
        return Container::getInstance()->make(DefinitionRegistry::class)->definitionsFor($modelClass);
    }
}

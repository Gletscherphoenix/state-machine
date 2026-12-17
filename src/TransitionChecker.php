<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine;

use Gletscherphoenix\StateMachine\Contracts\HasTransitions;
use Illuminate\Database\Eloquent\Model;

/**
 * Checks transitions against the state machine and hands the ones it does not allow to the
 * {@see InvalidTransitionReporter}, unless guards are switched off with {@see self::withoutGuards()}.
 *
 * @internal
 */
final class TransitionChecker
{
    /**
     * How many {@see self::withoutGuards()} calls are running.
     */
    private int $unguardedDepth = 0;

    public function __construct(
        private readonly InvalidTransitionReporter $reporter,
    ) {
    }

    /**
     * Report a transition the state machine does not allow (throws by default), unless guards are off.
     */
    public function guard(Model $model, StateMachineDefinition $definition, ?HasTransitions $from, ?HasTransitions $to, TransitionSource $source): void
    {
        if (! $this->isUnguarded() && ! $definition->allows($from, $to, $model)) {
            $this->reporter->report($model, $definition->attribute, $from, $to, $source);
        }
    }

    public function isUnguarded(): bool
    {
        return $this->unguardedDepth > 0;
    }

    /**
     * Run the callback without checking transitions, e.g. to create models in a later state from a
     * factory or seeder.
     *
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return TResult
     */
    public function withoutGuards(callable $callback): mixed
    {
        $this->unguardedDepth++;

        try {
            return $callback();
        } finally {
            $this->unguardedDepth--;
        }
    }
}

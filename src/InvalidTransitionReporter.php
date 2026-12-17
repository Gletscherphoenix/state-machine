<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine;

use Closure;
use Gletscherphoenix\StateMachine\Contracts\HasTransitions;
use Gletscherphoenix\StateMachine\Exceptions\InvalidStateTransition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Container\Container;
use Psr\Log\LoggerInterface;

/**
 * Decides what happens to a transition that is not allowed: throw, call the custom handler, or log a warning.
 * Configured through {@see StateMachine}.
 *
 * @internal
 */
final class InvalidTransitionReporter
{
    private bool $preventsInvalidTransitions = true;

    /**
     * @var (Closure(InvalidStateTransition): void)|null
     */
    private ?Closure $handler = null;

    public function preventInvalidTransitions(bool $value): void
    {
        $this->preventsInvalidTransitions = $value;
    }

    public function preventsInvalidTransitions(): bool
    {
        return $this->preventsInvalidTransitions;
    }

    /**
     * The handler receives the {@see InvalidStateTransition} that would be thrown.
     *
     * @param  (callable(InvalidStateTransition): void)|null  $handler
     */
    public function handleInvalidTransitionUsing(?callable $handler): void
    {
        $this->handler = $handler === null ? null : $handler(...);
    }

    public function report(Model $model, string $attribute, ?HasTransitions $from, ?HasTransitions $to, TransitionSource $source): void
    {
        $exception = new InvalidStateTransition($model, $attribute, $from, $to, $source);

        if (! $this->preventsInvalidTransitions) {
            $this->logger()->warning($exception->getMessage(), $exception->context());

            return;
        }

        if ($this->handler instanceof Closure) {
            ($this->handler)($exception);

            return;
        }

        throw $exception;
    }

    /**
     * Resolved when needed, not injected: this object lives for the whole process (Octane, queue
     * workers), and a logger swapped later (Log::spy() in a test) must be used.
     */
    private function logger(): LoggerInterface
    {
        return Container::getInstance()->make(LoggerInterface::class);
    }
}

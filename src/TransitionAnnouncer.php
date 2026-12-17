<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine;

use Gletscherphoenix\StateMachine\Events\StateTransitioned;
use Gletscherphoenix\StateMachine\Events\StateTransitioning;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Eloquent\Model;

/**
 * Dispatches the {@see StateTransitioning} and {@see StateTransitioned} events for the steps a save
 * persists.
 *
 * @internal
 */
final readonly class TransitionAnnouncer
{
    public function __construct(
        private StateMachineResolver $resolver,
        private TransitionJournal $journal,
    ) {
    }

    /**
     * Dispatch one {@see StateTransitioning} per step the save is about to persist. False when a
     * listener returned false, which cancels the save.
     */
    public function announceUpcoming(Model $model): bool
    {
        $events = $this->events($model);

        foreach ($this->stepsToAnnounce($model, ! $model->exists) as [$attribute, $step, $forced]) {
            if ($events?->until(new StateTransitioning($model, $attribute, $step->from, $step->to, $forced, $step->metadata)) === false) {
                return false;
            }
        }

        return true;
    }

    /**
     * Dispatch one {@see StateTransitioned} per step the save persisted. Runs before the original values
     * are synced, so they still hold the states the save moved away from. A step is forced when the
     * enum does not allow it (forced, unguarded, or let through in lenient mode).
     */
    public function announce(Model $model): void
    {
        $events = $this->events($model);

        foreach ($this->stepsToAnnounce($model, $this->journal->isInserting($model)) as [$attribute, $step, $forced]) {
            $events?->dispatch(new StateTransitioned($model, $attribute, $step->from, $step->to, $forced, $step->metadata));
        }

        $this->journal->forget($model);
    }

    /**
     * The dispatcher Eloquent gave the model, so faked or swapped dispatchers (Event::fake()) are
     * used as they are for model events.
     */
    private function events(Model $model): ?Dispatcher
    {
        return $model::getEventDispatcher();
    }

    /**
     * The steps a save persists for every state machine of the model, with their attribute and whether
     * the enum does not allow them (forced).
     *
     * @return iterable<array{string, TransitionStep, bool}>
     */
    private function stepsToAnnounce(Model $model, bool $inserted): iterable
    {
        foreach ($this->resolver->definitionsFor($model) as $definition) {
            foreach ($this->journal->persistedSteps($model, $definition, $inserted) as $step) {
                yield [$definition->attribute, $step, ! $definition->allows($step->from, $step->to)];
            }
        }
    }
}

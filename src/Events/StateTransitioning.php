<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Events;

use Gletscherphoenix\StateMachine\Contracts\HasTransitions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Queue\SerializesModels;

/**
 * A save is about to persist a state machine step. `forced` is true for a forced transition: a step
 * the enum does not allow directly (off the path or skipping ahead), however it was made.
 *
 * Dispatched while saving, after all assignments, once per step (like {@see StateTransitioned}). A
 * listener that returns false cancels the save, which then returns false, like a `saving` listener.
 *
 * @template TState of HasTransitions
 */
final readonly class StateTransitioning
{
    use SerializesModels;

    /**
     * @param  TState|null  $from
     * @param  TState|null  $to
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public Model $model,
        public string $attribute,
        public ?HasTransitions $from,
        public ?HasTransitions $to,
        public bool $forced,
        public array $metadata = [],
    ) {
    }
}

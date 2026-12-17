<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Events;

use Gletscherphoenix\StateMachine\Contracts\HasTransitions;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Queue\SerializesModels;

/**
 * A state machine attribute changed and the model was saved. Dispatched after the save, and inside a
 * database transaction only once it commits (never when it rolls back), once per step: chained
 * transitionTo() calls before one save dispatch one event each. `from` is null when the model was
 * created, `forced` is true for a forced transition: a step the enum does not allow directly (off
 * the path or skipping ahead), however it was made (forceTransitionTo(), without guards, or let
 * through in lenient mode). `metadata` is what the transition method got.
 *
 * @template TState of HasTransitions
 */
final readonly class StateTransitioned implements ShouldDispatchAfterCommit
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

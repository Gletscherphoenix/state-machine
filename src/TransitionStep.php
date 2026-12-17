<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine;

use Gletscherphoenix\StateMachine\Contracts\HasTransitions;

/**
 * One move of a state machine since the last save, with the metadata its transition method was given.
 *
 * @internal
 */
final readonly class TransitionStep
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public ?HasTransitions $from,
        public ?HasTransitions $to,
        public array $metadata = [],
    ) {
    }
}

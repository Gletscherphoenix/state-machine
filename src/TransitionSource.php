<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine;

/**
 * Where a transition that is not allowed came from.
 */
enum TransitionSource: string
{
    /**
     * A direct assignment, also through fill(), update() or create(); checked against the original
     * state, or against the current one for a relaxed state machine. A strict state machine refuses
     * assignments that change the state before they are checked, so it reports none.
     */
    case Assignment = 'assignment';

    /**
     * transitionTo(); checked against the current state.
     */
    case Transition = 'transition';
}

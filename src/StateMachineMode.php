<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine;

use Gletscherphoenix\StateMachine\AssignmentPolicies\AssignmentPolicy;
use Gletscherphoenix\StateMachine\AssignmentPolicies\DefaultAssignmentPolicy;
use Gletscherphoenix\StateMachine\AssignmentPolicies\RelaxedAssignmentPolicy;
use Gletscherphoenix\StateMachine\AssignmentPolicies\StrictAssignmentPolicy;
use Gletscherphoenix\StateMachine\Attributes\IsStateMachine;

/**
 * How a state machine treats direct assignments to its attribute (also through fill(), update() and
 * create()), declared through {@see IsStateMachine}. The transition methods and forced transitions
 * work the same in every mode.
 */
enum StateMachineMode: string
{
    /**
     * Assignments are checked against the original (saved) state, so several assignments before one
     * save cannot chain transitions.
     */
    case Default = 'default';

    /**
     * Assignments work like transitionTo(): checked against the current state, so they may chain
     * through intermediate states before one save, each step dispatching its own events.
     */
    case Relaxed = 'relaxed';

    /**
     * Assignments must not change the state: every change goes through the transition methods.
     * Assigning the current state again and setting the initial state on a model without a state
     * pass; {@see StateMachine::withoutGuards()} lets every assignment through.
     */
    case Strict = 'strict';

    /**
     * The class that treats assignments in this mode.
     *
     * @return class-string<AssignmentPolicy>
     *
     * @internal
     */
    public function policy(): string
    {
        return match ($this) {
            self::Default => DefaultAssignmentPolicy::class,
            self::Relaxed => RelaxedAssignmentPolicy::class,
            self::Strict => StrictAssignmentPolicy::class,
        };
    }
}

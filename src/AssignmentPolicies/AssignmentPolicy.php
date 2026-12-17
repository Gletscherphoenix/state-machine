<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\AssignmentPolicies;

use Gletscherphoenix\StateMachine\Contracts\HasTransitions;
use Gletscherphoenix\StateMachine\StateMachineDefinition;
use Gletscherphoenix\StateMachine\StateMachineMode;
use Illuminate\Database\Eloquent\Model;

/**
 * How one {@see StateMachineMode} treats a direct assignment to a state machine attribute.
 *
 * @internal
 */
interface AssignmentPolicy
{
    /**
     * Check the assignment of the state and record it in the journal; a transition that is not
     * allowed goes to the invalid-transition reporter (throws by default).
     */
    public function assign(Model $model, StateMachineDefinition $definition, ?HasTransitions $to): void;
}

<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\AssignmentPolicies;

use Gletscherphoenix\StateMachine\Contracts\HasTransitions;
use Gletscherphoenix\StateMachine\Exceptions\DirectAssignmentNotAllowed;
use Gletscherphoenix\StateMachine\StateMachineDefinition;
use Gletscherphoenix\StateMachine\StateMachineMode;
use Gletscherphoenix\StateMachine\StateMachineResolver;
use Gletscherphoenix\StateMachine\TransitionChecker;
use Illuminate\Database\Eloquent\Model;

/**
 * {@see StateMachineMode::Strict}: only assignments that keep the current state or set the initial
 * state of a model without a state pass; unguarded, assignments are treated as in the default mode.
 *
 * @internal
 */
final readonly class StrictAssignmentPolicy implements AssignmentPolicy
{
    public function __construct(
        private StateMachineResolver $resolver,
        private TransitionChecker $checker,
        private DefaultAssignmentPolicy $default,
        private RelaxedAssignmentPolicy $relaxed,
    ) {
    }

    /**
     * @throws DirectAssignmentNotAllowed when the assignment changes the state.
     */
    public function assign(Model $model, StateMachineDefinition $definition, ?HasTransitions $to): void
    {
        $current = $this->resolver->currentState($model, $definition);

        if ($to === $current) {
            return;
        }

        if ($this->checker->isUnguarded()) {
            $this->default->assign($model, $definition, $to);

            return;
        }

        if (! $current instanceof HasTransitions && $to === $definition->initial) {
            $this->relaxed->assign($model, $definition, $to);

            return;
        }

        throw DirectAssignmentNotAllowed::for($model, $definition->attribute, $to);
    }
}

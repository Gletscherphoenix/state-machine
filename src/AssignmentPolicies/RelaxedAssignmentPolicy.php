<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\AssignmentPolicies;

use Gletscherphoenix\StateMachine\Contracts\HasTransitions;
use Gletscherphoenix\StateMachine\StateMachineDefinition;
use Gletscherphoenix\StateMachine\StateMachineMode;
use Gletscherphoenix\StateMachine\StateMachineResolver;
use Gletscherphoenix\StateMachine\TransitionChecker;
use Gletscherphoenix\StateMachine\TransitionJournal;
use Gletscherphoenix\StateMachine\TransitionSource;
use Illuminate\Database\Eloquent\Model;

/**
 * {@see StateMachineMode::Relaxed}: an assignment is checked against the current state, like
 * transitionTo(), and recorded as a step.
 *
 * @internal
 */
final readonly class RelaxedAssignmentPolicy implements AssignmentPolicy
{
    public function __construct(
        private StateMachineResolver $resolver,
        private TransitionChecker $checker,
        private TransitionJournal $journal,
    ) {
    }

    public function assign(Model $model, StateMachineDefinition $definition, ?HasTransitions $to): void
    {
        $from = $this->resolver->currentState($model, $definition);
        $this->checker->guard($model, $definition, $from, $to, TransitionSource::Assignment);

        $this->journal->recordStep($model, $definition, $from, $to);
    }
}

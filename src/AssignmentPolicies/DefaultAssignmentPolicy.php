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
use Gletscherphoenix\StateMachine\TransitionStep;
use Illuminate\Database\Eloquent\Model;

/**
 * {@see StateMachineMode::Default}: an assignment is checked against the original state and replaces
 * any recorded steps. Assigning the current state again changes nothing and keeps them.
 *
 * @internal
 */
final readonly class DefaultAssignmentPolicy implements AssignmentPolicy
{
    public function __construct(
        private StateMachineResolver $resolver,
        private TransitionChecker $checker,
        private TransitionJournal $journal,
    ) {
    }

    public function assign(Model $model, StateMachineDefinition $definition, ?HasTransitions $to): void
    {
        if ($to === $this->resolver->currentState($model, $definition)) {
            return;
        }

        $from = $this->resolver->originalState($model, $definition);
        $this->checker->guard($model, $definition, $from, $to, TransitionSource::Assignment);

        $this->journal->replaceSteps($model, $definition, $from === $to ? [] : [new TransitionStep($from, $to)]);
    }
}

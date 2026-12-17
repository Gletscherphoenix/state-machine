<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Contracts;

use Illuminate\Database\Eloquent\Model;

/**
 * A state enum that adds conditions on the model to its allowed transitions, for apps that prefer
 * keeping such rules next to the graph over {@see \Gletscherphoenix\StateMachine\Events\StateTransitioning}
 * listeners. Asked at transition time, and only for transitions
 * {@see HasTransitions::allowedTransitions()} lists.
 */
interface GuardsTransitions extends HasTransitions
{
    /**
     * Whether this state may move to the listed state for this model right now.
     */
    public function allowsTransitionTo(HasTransitions $to, Model $model, string $attribute): bool;
}

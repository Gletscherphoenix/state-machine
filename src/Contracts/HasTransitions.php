<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Contracts;

use BackedEnum;

/**
 * A backed enum whose cases are the states of a state machine. Each case names the states it may
 * move to; the package checks transitions against that list.
 */
interface HasTransitions extends BackedEnum
{
    /**
     * The states this state may move to. An empty list makes it a final state.
     *
     * @return list<static>
     */
    public function allowedTransitions(): array;
}

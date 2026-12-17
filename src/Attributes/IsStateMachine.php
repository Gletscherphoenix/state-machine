<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Attributes;

use Attribute;
use Gletscherphoenix\StateMachine\Contracts\HasTransitions;
use Gletscherphoenix\StateMachine\StateMachineMode;
use InvalidArgumentException;

/**
 * Declares a model attribute as a state machine whose states are the cases of the given enum.
 * Repeat it for models with more than one state machine. The model needs the
 * {@see \Gletscherphoenix\StateMachine\Concerns\HasStateMachines} trait.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class IsStateMachine
{
    /**
     * @param  class-string<HasTransitions>  $enum
     * @param  HasTransitions|null  $initial  State new models start in; may instead be a default in the
     *                                         model's $attributes.
     * @param  string|null  $forceAbility  Gate ability that authorizes forced transitions, e.g. for
     *                                     backoffice and support users who correct or reset a state.
     * @param  bool  $allowForce  Allow forced transitions without a gate ability, for every caller
     *                            (HTTP included); only for state machines forced from jobs and
     *                            commands alone. Not together with $forceAbility.
     * @param  StateMachineMode  $mode  How direct assignments to the attribute are treated: checked
     *                                  against the original state (default), like transitionTo()
     *                                  (relaxed), or refused when they change the state (strict).
     */
    public function __construct(
        public string $enum,
        public string $attribute,
        public ?HasTransitions $initial = null,
        public ?string $forceAbility = null,
        public bool $allowForce = false,
        public StateMachineMode $mode = StateMachineMode::Default,
    ) {
        if (preg_match('/\S/', $attribute) !== 1) {
            throw new InvalidArgumentException("The state machine attribute for [{$enum}] must not be empty.");
        }

        if (! is_subclass_of($enum, HasTransitions::class)) {
            throw new InvalidArgumentException("State machine enum [{$enum}] must implement [".HasTransitions::class.'].');
        }

        if ($initial instanceof HasTransitions && ! $initial instanceof $enum) {
            throw new InvalidArgumentException("The initial state of [{$attribute}] must be a case of [{$enum}].");
        }

        if ($forceAbility !== null && $allowForce) {
            throw new InvalidArgumentException("The state machine [{$attribute}] must declare either forceAbility or allowForce, not both.");
        }
    }
}

<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Rules;

use BackedEnum;
use Closure;
use Gletscherphoenix\StateMachine\Contracts\HasTransitions;
use Gletscherphoenix\StateMachine\StateMachineGuard;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/**
 * Validates input for a state machine attribute: the value must be one of the enum's states and a
 * state the model's current state may move to (or the current state itself). Given a model class,
 * a new model is checked, which starts in the initial state.
 *
 * Like {@see \Gletscherphoenix\StateMachine\Concerns\HasStateMachines::transitionTo()}, it checks against the
 * current value. For input that is assigned directly (fill(), update()), which is checked against
 * the original value, use {@see self::againstOriginal()}. Relaxed state machines check assignments
 * against the current value as well; strict ones refuse assignments that change the state.
 */
final readonly class AllowedTransition implements ValidationRule
{
    /**
     * @param  Model|class-string<Model>  $model
     */
    public function __construct(
        private Model|string $model,
        private string $attribute,
        private bool $checksOriginal = false,
    ) {
    }

    /**
     * The rule for the state machine attribute of the model, or of a new model of the class.
     *
     * @param  Model|class-string<Model>  $model
     */
    public static function for(Model|string $model, string $attribute): self
    {
        return new self($model, $attribute);
    }

    /**
     * Check against the original (saved) state, like a direct assignment does, instead of the current one.
     */
    public function againstOriginal(): self
    {
        return new self($this->model, $this->attribute, true);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $model = $this->model instanceof Model ? $this->model : new $this->model();
        $guard = StateMachineGuard::instance();
        $definition = $guard->resolveAttribute($model, $this->attribute);

        $state = $definition->coerce($value);

        if (! $state instanceof HasTransitions) {
            $fail('state-machine::validation.invalid_state')->translate();

            return;
        }

        $current = $this->checksOriginal ? $guard->originalState($model, $definition) : $guard->currentState($model, $definition);

        if ($definition->allows($current, $state, $model)) {
            return;
        }

        if (! $current instanceof HasTransitions) {
            $fail('state-machine::validation.initial_state_required')->translate([
                'initial' => $this->describe($definition->initial),
            ]);

            return;
        }

        $fail('state-machine::validation.transition_not_allowed')->translate([
            'from' => $this->describe($current),
            'to' => $this->describe($state),
        ]);
    }

    /**
     * The state's label when the enum offers one, its value otherwise.
     */
    private function describe(BackedEnum $state): string
    {
        $label = method_exists($state, 'label') ? $state->label() : null;

        return is_string($label) ? $label : (string) $state->value;
    }
}

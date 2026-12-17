<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine;

use Gletscherphoenix\StateMachine\Attributes\IsStateMachine;
use Gletscherphoenix\StateMachine\Contracts\GuardsTransitions;
use Gletscherphoenix\StateMachine\Contracts\HasTransitions;
use Illuminate\Database\Eloquent\Model;
use LogicException;
use ReflectionEnum;
use ReflectionNamedType;
use ValueError;

/**
 * A state machine a model declares through {@see IsStateMachine}, as {@see StateMachine::definitionsFor()}
 * returns it. Its public properties are the package API; its methods hold the rules every check shares
 * (how raw input becomes a state and which transitions are allowed) and are internal.
 */
final readonly class StateMachineDefinition
{
    /**
     * The enum's backing type: `int` or `string`.
     */
    private string $backingType;

    /**
     * @param  class-string<HasTransitions>  $enum
     * @param  HasTransitions  $initial  The state new models start in.
     * @param  string|null  $forceAbility  Gate ability that authorizes forced transitions.
     * @param  bool  $allowForce  Whether forced transitions are allowed without a gate ability.
     * @param  StateMachineMode  $mode  How direct assignments to the attribute are treated.
     */
    public function __construct(
        public string $enum,
        public string $attribute,
        public HasTransitions $initial,
        public ?string $forceAbility = null,
        public bool $allowForce = false,
        public StateMachineMode $mode = StateMachineMode::Default,
    ) {
        $backingType = (new ReflectionEnum($enum))->getBackingType();
        $this->backingType = $backingType instanceof ReflectionNamedType ? $backingType->getName() : 'string';
    }

    /**
     * Build the definition for a model class. The initial state comes from the attribute or from the
     * model's default $attributes; one of them is required, and they must agree when both are given.
     *
     * @param  class-string  $modelClass
     * @param  array<array-key, mixed>  $defaultAttributes  The model's default $attributes.
     */
    public static function fromAttribute(IsStateMachine $attribute, string $modelClass, array $defaultAttributes): self
    {
        $name = $attribute->attribute;
        $default = $defaultAttributes[$name] ?? null;

        if (is_int($default) || is_string($default)) {
            $default = $attribute->enum::from($default);
        } elseif (! $default instanceof $attribute->enum) {
            $default = null;
        }

        if ($attribute->initial instanceof HasTransitions && $default !== null && $attribute->initial !== $default) {
            throw new LogicException("[{$modelClass}::{$name}] declares the initial state [{$attribute->initial->value}] but defaults to [{$default->value}] in \$attributes.");
        }

        $initial = $attribute->initial ?? $default
            ?? throw new LogicException("[{$modelClass}::{$name}] needs an initial state: pass initial: to #[IsStateMachine] or give it a default in \$attributes.");

        return new self($attribute->enum, $name, $initial, $attribute->forceAbility, $attribute->allowForce, $attribute->mode);
    }

    /**
     * The state the value stands for: a case of the enum, or its backing value of the backing type.
     * Null for anything else; input is not normalized, so "2" is no state of an int-backed enum.
     *
     * @internal
     */
    public function coerce(mixed $value): ?HasTransitions
    {
        return match (true) {
            $value instanceof $this->enum => $value,
            (is_int($value) || is_string($value)) && $this->isOfBackingType($value) => $this->enum::tryFrom($value),
            default => null,
        };
    }

    /**
     * The state a stored value stands for. Unlike input, stored values may be normalized: some database
     * drivers return integer columns as numeric strings. Throws a ValueError for an unknown value.
     *
     * @internal
     */
    public function fromStorage(mixed $value): ?HasTransitions
    {
        if ($value === null || $value instanceof $this->enum) {
            return $value;
        }

        if ($this->backingType === 'int' && is_string($value) && is_numeric($value)) {
            $value = (int) $value;
        }

        if (! is_int($value) && ! is_string($value)) {
            throw new ValueError('['.get_debug_type($value)."] is not a valid backing value for enum [{$this->enum}].");
        }

        return $this->enum::from($value);
    }

    /**
     * The magic methods a model offers for this state machine, e.g. tryTransitionPaymentStatusTo() for
     * payment_status, each calling the named transition method with this attribute.
     *
     * @return array<string, TransitionMethod>
     *
     * @internal
     */
    public function magicMethods(): array
    {
        $methods = [];

        foreach (TransitionMethod::cases() as $transitionMethod) {
            $methods[$transitionMethod->magicMethodName($this->attribute)] = $transitionMethod;
        }

        return $methods;
    }

    /**
     * Whether the raw value has the enum's backing type, the only raw values a state may be given as.
     *
     * @internal
     */
    public function isOfBackingType(int|string $value): bool
    {
        return $this->backingType === 'int' ? is_int($value) : is_string($value);
    }

    /**
     * Whether the state machine may move from one state to the other. Unchanged states always pass,
     * an unset state (null) may only move to the initial state; otherwise the target must be in the
     * enum's allowed transitions. Given the model, an enum implementing {@see GuardsTransitions} is
     * asked as well.
     *
     * @internal
     */
    public function allows(?HasTransitions $from, ?HasTransitions $to, ?Model $model = null): bool
    {
        if ($from === $to) {
            return true;
        }

        if (! $from instanceof HasTransitions) {
            return $to === $this->initial;
        }

        if (! $to instanceof HasTransitions || ! in_array($to, $from->allowedTransitions(), true)) {
            return false;
        }

        return ! $model instanceof Model || ! $from instanceof GuardsTransitions || $from->allowsTransitionTo($to, $model, $this->attribute);
    }
}

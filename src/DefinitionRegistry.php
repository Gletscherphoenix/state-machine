<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine;

use Gletscherphoenix\StateMachine\Attributes\IsStateMachine;
use Gletscherphoenix\StateMachine\Concerns\HasStateMachines;
use Illuminate\Database\Eloquent\Model;
use LogicException;
use ReflectionClass;

/**
 * Reads the state machines a model class declares through {@see IsStateMachine} into definitions and
 * caches them per class.
 *
 * @internal
 */
final class DefinitionRegistry
{
    /**
     * @var array<class-string<Model>, array<string, StateMachineDefinition>>
     */
    private array $definitions = [];

    /**
     * The state machines the model class and its parent classes declare, keyed by attribute. A
     * subclass that declares an attribute again replaces the parent's declaration.
     *
     * @param  class-string<Model>  $modelClass
     * @return array<string, StateMachineDefinition>
     *
     * @throws LogicException when the class declares state machines but does not use {@see HasStateMachines}.
     */
    public function definitionsFor(string $modelClass): array
    {
        if (isset($this->definitions[$modelClass])) {
            return $this->definitions[$modelClass];
        }

        $declarations = $this->declarations($modelClass);

        if ($declarations !== [] && ! in_array(HasStateMachines::class, class_uses_recursive($modelClass), true)) {
            throw new LogicException("[{$modelClass}] declares state machines with #[IsStateMachine] but does not use the [".HasStateMachines::class.'] trait, so they are not guarded.');
        }

        $defaultAttributes = (new ReflectionClass($modelClass))->getDefaultProperties()['attributes'] ?? [];

        return $this->definitions[$modelClass] = array_map(
            fn (IsStateMachine $declaration): StateMachineDefinition => StateMachineDefinition::fromAttribute($declaration, $modelClass, is_array($defaultAttributes) ? $defaultAttributes : []),
            $declarations,
        );
    }

    /**
     * The declarations of the class and its parents, keyed by attribute; PHP attributes are not inherited.
     *
     * @param  class-string  $class
     * @return array<string, IsStateMachine>
     */
    private function declarations(string $class): array
    {
        $parentClass = get_parent_class($class);
        $declarations = $parentClass !== false && is_subclass_of($parentClass, Model::class) ? $this->declarations($parentClass) : [];
        $ownDeclarations = [];

        foreach ((new ReflectionClass($class))->getAttributes(IsStateMachine::class) as $attribute) {
            $declaration = $attribute->newInstance();

            if (isset($ownDeclarations[$declaration->attribute])) {
                throw new LogicException("[{$class}] declares the state machine [{$declaration->attribute}] more than once.");
            }

            $ownDeclarations[$declaration->attribute] = $declaration;
        }

        return [...$declarations, ...$ownDeclarations];
    }
}

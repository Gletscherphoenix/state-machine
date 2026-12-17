<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Attributes\IsStateMachine;
use Gletscherphoenix\StateMachine\Concerns\HasStateMachines;
use Gletscherphoenix\StateMachine\DefinitionRegistry;
use Gletscherphoenix\StateMachine\Tests\Fixtures\InheritedStateMachineItem;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\RedeclaredStateMachineItem;
use Illuminate\Database\Eloquent\Model;

it('rejects a state machine declared twice for the same attribute', function (): void {
    $model = new #[IsStateMachine(ModerationState::class, 'status')] #[IsStateMachine(ModerationState::class, 'status')] class extends Model {};

    expect(fn (): array => (new DefinitionRegistry())->definitionsFor($model::class))
        ->toThrow(LogicException::class, 'declares the state machine [status] more than once');
});

it('rejects a model that declares state machines without the trait', function (): void {
    $model = new #[IsStateMachine(ModerationState::class, 'status', initial: ModerationState::None)] class extends Model {};

    expect(fn (): array => (new DefinitionRegistry())->definitionsFor($model::class))
        ->toThrow(LogicException::class, 'does not use the ['.HasStateMachines::class.'] trait');
});

it('reads no state machines from a model without declarations or trait', function (): void {
    $model = new class extends Model {};

    expect((new DefinitionRegistry())->definitionsFor($model::class))->toBe([]);
});

it('inherits the state machines of parent classes', function (): void {
    $definitions = (new DefinitionRegistry())->definitionsFor(InheritedStateMachineItem::class);

    expect($definitions)->toHaveKeys(['status'])
        ->and($definitions['status']->enum)->toBe(ModerationState::class);
});

it('lets a subclass replace an inherited state machine and add its own', function (): void {
    $definitions = (new DefinitionRegistry())->definitionsFor(RedeclaredStateMachineItem::class);

    expect(array_keys($definitions))->toBe(['status', 'review_status'])
        ->and($definitions['status']->forceAbility)->toBe('forceRedeclaredStatus');
});

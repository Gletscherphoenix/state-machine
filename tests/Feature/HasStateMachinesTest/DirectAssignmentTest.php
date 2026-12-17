<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Attributes\IsStateMachine;
use Gletscherphoenix\StateMachine\Concerns\HasStateMachines;
use Gletscherphoenix\StateMachine\Events\StateTransitioned;
use Gletscherphoenix\StateMachine\Exceptions\InvalidStateTransition;
use Gletscherphoenix\StateMachine\Tests\Fixtures\InheritedStateMachineItem;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\PrioritizedItem;
use Gletscherphoenix\StateMachine\Tests\Fixtures\Priority;
use Illuminate\Database\Eloquent\MissingAttributeException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Gletscherphoenix\StateMachine\Tests\Fixtures\StateMachineItem;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

it('creates items in any state through the factory without guards', function (ModerationState $state): void {
    $item = StateMachineItem::factory()->inState($state)->create();

    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'status' => $state->value]);
})->with(ModerationState::cases());

it('rejects creating an item in a state the initial state may not move to', function (): void {
    expect(fn (): StateMachineItem => StateMachineItem::factory()->create(['status' => ModerationState::Approved]))
        ->toThrow(InvalidStateTransition::class);
    assertDatabaseCount('state_machine_items', 0);
});

it('rejects a transition of a model loaded without the state attribute', function (): void {
    $item = StateMachineItem::factory()->inState(ModerationState::PendingReview)->create();
    $partial = StateMachineItem::query()->select('id')->findOrFail($item->id);

    expect(fn (): ModerationState => $partial->status = ModerationState::Approved)->toThrow(MissingAttributeException::class)
        ->and(fn (): StateMachineItem => $partial->transitionTo(ModerationState::Approved))->toThrow(MissingAttributeException::class);
});

it('saves other attributes of a model loaded without the state attribute', function (): void {
    $item = StateMachineItem::factory()->inState(ModerationState::PendingReview)->create();
    $partial = StateMachineItem::query()->select(['id', 'review_status'])->findOrFail($item->id);

    $partial->update(['review_status' => 'none']);

    expect($item->fresh()?->status)->toBe(ModerationState::PendingReview);
    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'review_status' => 'none']);
});

it('saves an allowed transition assigned directly', function (?ModerationState $from, ModerationState $to): void {
    $item = StateMachineItem::factory()->inState($from)->create();

    $item->status = $to;
    $item->save();

    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'status' => $to->value]);
})->with('allowed transitions');

it('throws on a forbidden direct assignment and keeps the state', function (?ModerationState $from, ModerationState $to): void {
    $item = StateMachineItem::factory()->inState($from)->create();

    expect(fn (): ModerationState => $item->status = $to)->toThrow(InvalidStateTransition::class)
        ->and($item->status)->toBe($from)
        ->and($item->isDirty())->toBeFalse();
})->with('forbidden transitions');

it('rejects a forbidden state given as its value', function (): void {
    $item = StateMachineItem::factory()->create();

    expect(fn (): string => $item->status = 'approved')->toThrow(InvalidStateTransition::class);
});

it('rejects a forbidden state passed to update', function (): void {
    $item = StateMachineItem::factory()->create();

    expect(fn () => $item->update(['status' => ModerationState::Approved]))->toThrow(InvalidStateTransition::class);
    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'status' => 'none']);
});

it('checks repeated direct assignments against the original state', function (): void {
    $item = StateMachineItem::factory()->create();

    $item->status = ModerationState::PendingReview;

    expect(fn (): ModerationState => $item->status = ModerationState::Approved)->toThrow(InvalidStateTransition::class);
});

it('checks a direct assignment after a transition against the original state', function (): void {
    $item = StateMachineItem::factory()->create();

    $item->transitionTo(ModerationState::PendingReview);

    expect(fn (): ModerationState => $item->status = ModerationState::Rejected)->toThrow(InvalidStateTransition::class)
        ->and($item->status)->toBe(ModerationState::PendingReview);
});

it('rejects clearing the state', function (): void {
    $item = StateMachineItem::factory()->create();

    expect(fn (): null => $item->status = null)->toThrow(InvalidStateTransition::class);
});

it('guards the state machine a model inherits from its parent', function (): void {
    $item = InheritedStateMachineItem::factory()->create();

    expect(fn (): ModerationState => $item->status = ModerationState::Approved)->toThrow(InvalidStateTransition::class)
        ->and($item->fresh()?->status)->toBe(ModerationState::None);
});

it('guards int-backed state machines given their int value', function (): void {
    $item = PrioritizedItem::factory()->create();

    $item->priority = 2;
    $item->save();

    expect($item->fresh()?->priority)->toBe(Priority::Normal)
        ->and(fn (): int => $item->priority = 1)->toThrow(InvalidStateTransition::class);
});

it('rejects raw values that do not match the backing type instead of normalizing them', function (string $value): void {
    $item = PrioritizedItem::factory()->create();

    expect(fn (): string => $item->priority = $value)->toThrow(InvalidArgumentException::class, 'Normalize the input')
        ->and($item->priority)->toBe(Priority::Low);
})->with(['numeric string' => ['2'], 'non-numeric string' => ['high']]);

it('keeps guarding when the model has methods named like former trait internals', function (): void {
    $item = new #[IsStateMachine(ModerationState::class, 'status', initial: ModerationState::None)] class extends Model {
        use HasStateMachines;

        protected $table = 'state_machine_items';

        public function currentState(): string
        {
            return 'relation';
        }

        public function allowsTransition(): bool
        {
            return true;
        }
    };
    $item->setAttribute('status', ModerationState::None);

    expect(fn (): Model => $item->transitionTo(ModerationState::Approved))->toThrow(InvalidStateTransition::class);
});

it('keeps guarding when the model or another trait overrides setAttribute', function (): void {
    $item = new #[IsStateMachine(ModerationState::class, 'status', initial: ModerationState::None)] class extends Model {
        use HasStateMachines;

        protected $table = 'state_machine_items';

        public function setAttribute($key, $value): mixed
        {
            return parent::setAttribute($key, $value);
        }
    };
    $item->setAttribute('status', ModerationState::None);
    $item->save();

    expect(fn (): mixed => $item->setAttribute('status', ModerationState::Approved))->toThrow(InvalidStateTransition::class);
});

it('keeps chained transitions when the current state is assigned again', function (): void {
    $item = StateMachineItem::factory()->create();
    $item->transitionTo(ModerationState::PendingReview)->transitionTo(ModerationState::Approved);

    $item->status = ModerationState::Approved;
    $item->save();

    assertDatabaseHas('state_machine_items', ['id' => $item->id, 'status' => ModerationState::Approved->value]);
});

it('keeps the metadata of a transition when the current state is assigned again', function (): void {
    $item = StateMachineItem::factory()->create();
    $metadata = [];
    Event::listen(function (StateTransitioned $event) use (&$metadata): void {
        $metadata[] = $event->metadata;
    });

    $item->transitionTo(ModerationState::PendingReview, metadata: ['reason' => 'ready']);
    $item->status = ModerationState::PendingReview;
    $item->save();

    expect($metadata)->toBe([['reason' => 'ready']]);
});

<?php

declare(strict_types=1);

use Gletscherphoenix\StateMachine\Attributes\IsStateMachine;
use Gletscherphoenix\StateMachine\Concerns\HasStateMachines;
use Gletscherphoenix\StateMachine\Tests\Fixtures\DualStateMachineItem;
use Gletscherphoenix\StateMachine\Tests\Fixtures\ModerationState;
use Gletscherphoenix\StateMachine\Tests\Fixtures\RedeclaredStateMachineItem;
use Gletscherphoenix\StateMachine\Tests\Fixtures\StateMachineItem;
use Illuminate\Database\Eloquent\Model;

it('casts the state machine attribute to its enum without a declared cast', function (): void {
    $item = StateMachineItem::factory()->create();

    expect($item->fresh()?->status)->toBe(ModerationState::None);
});

it('rejects an explicit cast in casts() on a state machine attribute', function (string $cast): void {
    expect(fn (): Model => new #[IsStateMachine(ModerationState::class, 'status', initial: ModerationState::None)] class (cast: $cast) extends Model {
        use HasStateMachines;

        public function __construct(array $attributes = [], private readonly string $cast = 'string')
        {
            parent::__construct($attributes);
        }

        protected function casts(): array
        {
            return ['status' => $this->cast];
        }
    })->toThrow(LogicException::class, 'must not be cast');
})->with(['the same enum' => [ModerationState::class], 'another cast' => ['string']]);

it('rejects an explicit cast in $casts on a state machine attribute', function (): void {
    expect(fn (): Model => new #[IsStateMachine(ModerationState::class, 'status', initial: ModerationState::None)] class extends Model {
        use HasStateMachines;

        protected function casts(): array
        {
            return ['status' => 'string'];
        }
    })->toThrow(LogicException::class, 'must not be cast');
});

it('starts new models in the initial state', function (): void {
    expect((new StateMachineItem())->status)->toBe(ModerationState::None)
        ->and((new DualStateMachineItem())->review_status)->toBe(ModerationState::None)
        ->and((new RedeclaredStateMachineItem())->status)->toBe(ModerationState::PendingReview);
});

it('requires an initial state', function (): void {
    expect(fn (): Model => new #[IsStateMachine(ModerationState::class, 'status')] class extends Model {
        use HasStateMachines;
    })->toThrow(LogicException::class, 'needs an initial state');
});

it('rejects an initial state that contradicts the default attribute', function (): void {
    expect(fn (): Model => new #[IsStateMachine(ModerationState::class, 'status', initial: ModerationState::None)] class extends Model {
        use HasStateMachines;

        protected $attributes = ['status' => 'approved'];
    })->toThrow(LogicException::class, 'declares the initial state [none] but defaults to [approved]');
});

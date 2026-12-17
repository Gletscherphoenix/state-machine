<?php

declare(strict_types=1);

namespace Workbench\App\Models;

use Gletscherphoenix\StateMachine\Attributes\IsStateMachine;
use Gletscherphoenix\StateMachine\Concerns\HasStateMachines;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Workbench\App\Enums\OrderStatus;
use Workbench\Database\Factories\OrderFactory;

/**
 * Demo model: `status` is a state machine starting as draft; forcing it needs the `forceOrderStatus` ability.
 *
 * @property int $id
 * @property string $reference
 * @property OrderStatus|null $status
 */
#[IsStateMachine(OrderStatus::class, 'status', initial: OrderStatus::Draft, forceAbility: 'forceOrderStatus')]
final class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;
    use HasStateMachines;

    protected $guarded = [];

    /**
     * @return HasMany<OrderTransition, $this>
     */
    public function transitions(): HasMany
    {
        return $this->hasMany(OrderTransition::class)->latest('id');
    }

    protected static function newFactory(): OrderFactory
    {
        return OrderFactory::new();
    }
}

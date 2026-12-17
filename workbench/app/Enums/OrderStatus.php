<?php

declare(strict_types=1);

namespace Workbench\App\Enums;

use Gletscherphoenix\StateMachine\Contracts\HasTransitions;

enum OrderStatus: string implements HasTransitions
{
    case Draft = 'draft';
    case Placed = 'placed';
    case Paid = 'paid';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Placed, self::Cancelled],
            self::Placed => [self::Paid, self::Cancelled],
            self::Paid => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered],
            self::Delivered, self::Cancelled => [],
        };
    }

    public function label(): string
    {
        return ucfirst($this->value);
    }
}

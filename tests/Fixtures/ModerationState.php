<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Tests\Fixtures;

use Gletscherphoenix\StateMachine\Contracts\HasTransitions;

enum ModerationState: string implements HasTransitions
{
    case None = 'none';
    case PendingReview = 'pending_review';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::None => [self::PendingReview],
            self::PendingReview => [self::Approved, self::Rejected],
            self::Approved, self::Rejected => [],
        };
    }

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}

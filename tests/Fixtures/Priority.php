<?php

declare(strict_types=1);

namespace Gletscherphoenix\StateMachine\Tests\Fixtures;

use Gletscherphoenix\StateMachine\Contracts\GuardsTransitions;
use Gletscherphoenix\StateMachine\Contracts\HasTransitions;
use Illuminate\Database\Eloquent\Model;

/**
 * Int-backed states: a priority may only be raised one step at a time, and only to high while the
 * item's review status is approved.
 */
enum Priority: int implements GuardsTransitions
{
    case Low = 1;
    case Normal = 2;
    case High = 3;

    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Low => [self::Normal],
            self::Normal => [self::High],
            self::High => [],
        };
    }

    public function allowsTransitionTo(HasTransitions $to, Model $model, string $attribute): bool
    {
        return $to !== self::High || $model->getAttribute('review_status') === 'approved';
    }
}

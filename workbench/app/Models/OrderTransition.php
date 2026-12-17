<?php

declare(strict_types=1);

namespace Workbench\App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Log row written by the StateTransitioned listener, shown on the workbench page.
 *
 * @property int $id
 * @property int $order_id
 * @property string|null $from
 * @property string|null $to
 * @property bool $forced
 */
final class OrderTransition extends Model
{
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['forced' => 'boolean'];
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NotificationChannel;
use App\Enums\NotificationEvent;
use Illuminate\Database\Eloquent\Model;

/** Channel preference row (spec §5.9). Null user_id = org default. */
class NotificationRule extends Model
{
    protected $fillable = ['user_id', 'event', 'channel', 'enabled', 'mandatory'];

    protected function casts(): array
    {
        return [
            'event' => NotificationEvent::class,
            'channel' => NotificationChannel::class,
            'enabled' => 'boolean',
            'mandatory' => 'boolean',
        ];
    }
}

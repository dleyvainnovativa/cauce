<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NotificationChannel;
use App\Enums\NotificationEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Delivery ledger row (spec §5.9); idempotency via unique event_key+user+channel. */
class NotificationDelivery extends Model
{
    protected $fillable = ['event_key', 'user_id', 'channel', 'event', 'status', 'attempts', 'payload', 'error', 'sent_at'];

    protected function casts(): array
    {
        return [
            'channel' => NotificationChannel::class,
            'event' => NotificationEvent::class,
            'payload' => 'array',
            'sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}

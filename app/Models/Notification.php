<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NotificationEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** In-app notification (spec §5.9). */
class Notification extends Model
{
    protected $fillable = ['user_id', 'event', 'title', 'body', 'document_id', 'document_workflow_step_id', 'url', 'read_at'];

    protected function casts(): array
    {
        return ['event' => NotificationEvent::class, 'read_at' => 'datetime'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function document(): BelongsTo { return $this->belongsTo(Document::class); }

    public function scopeUnread($query) { return $query->whereNull('read_at'); }
}

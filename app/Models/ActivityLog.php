<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only audit entry (spec §5.13). No updated_at; never mutated.
 */
class ActivityLog extends Model
{
    protected $table = 'document_activity_logs';
    public $timestamps = false;

    protected $fillable = [
        'document_id', 'document_workflow_step_id', 'user_id',
        'action', 'description', 'old_values', 'new_values', 'justification', 'created_at',
    ];

    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array', 'created_at' => 'datetime'];
    }

    public function document(): BelongsTo { return $this->belongsTo(Document::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}

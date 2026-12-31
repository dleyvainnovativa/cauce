<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentStepAssignment extends Model
{
    protected $fillable = ['document_workflow_step_id', 'user_id', 'assigned_by', 'assigned_at', 'unassigned_at', 'note'];

    protected function casts(): array
    {
        return ['assigned_at' => 'datetime', 'unassigned_at' => 'datetime'];
    }

    public function step(): BelongsTo { return $this->belongsTo(DocumentWorkflowStep::class, 'document_workflow_step_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}

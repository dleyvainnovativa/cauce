<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentStepPause extends Model
{
    protected $fillable = ['document_workflow_step_id', 'paused_at', 'resumed_at', 'reason', 'paused_by'];

    protected function casts(): array
    {
        return ['paused_at' => 'datetime', 'resumed_at' => 'datetime'];
    }

    public function step(): BelongsTo { return $this->belongsTo(DocumentWorkflowStep::class, 'document_workflow_step_id'); }
}

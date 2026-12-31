<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentStepChecklist extends Model
{
    protected $fillable = ['document_workflow_step_id', 'label', 'required', 'position', 'completed', 'completed_at', 'completed_by'];

    protected function casts(): array
    {
        return ['required' => 'boolean', 'completed' => 'boolean', 'completed_at' => 'datetime'];
    }

    public function step(): BelongsTo { return $this->belongsTo(DocumentWorkflowStep::class, 'document_workflow_step_id'); }
}

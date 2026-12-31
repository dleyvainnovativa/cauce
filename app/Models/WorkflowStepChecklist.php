<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Required checklist item for a template step (spec §5.3).
 */
class WorkflowStepChecklist extends Model
{
    protected $fillable = ['workflow_template_step_id', 'label', 'required', 'position'];

    protected function casts(): array
    {
        return ['required' => 'boolean'];
    }

    public function step(): BelongsTo
    {
        return $this->belongsTo(WorkflowTemplateStep::class, 'workflow_template_step_id');
    }
}

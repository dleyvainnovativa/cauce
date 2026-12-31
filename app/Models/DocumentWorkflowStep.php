<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DeadlineMode;
use App\Enums\StepInstanceStatus;
use App\Services\DocumentStatusService;
use App\Support\Deadlines\DeadlineStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A document's own step instance (spec §5.5).
 */
class DocumentWorkflowStep extends Model
{
    protected $fillable = [
        'document_id', 'source_template_step_id', 'name', 'description', 'position',
        'department_id', 'assigned_to', 'default_role', 'max_seconds', 'deadline_mode',
        'warning_threshold_pct', 'requires_approval', 'requires_attachment',
        'completion_criteria', 'status', 'is_paused', 'started_at', 'due_at',
        'completed_at', 'completed_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => StepInstanceStatus::class,
            'deadline_mode' => DeadlineMode::class,
            'is_paused' => 'boolean',
            'requires_approval' => 'boolean',
            'requires_attachment' => 'boolean',
            'warning_threshold_pct' => 'integer',
            'started_at' => 'datetime',
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    // --- Relationships ------------------------------------------------
    public function document(): BelongsTo { return $this->belongsTo(Document::class); }
    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }
    public function checklists(): HasMany { return $this->hasMany(DocumentStepChecklist::class)->orderBy('position'); }
    public function assignments(): HasMany { return $this->hasMany(DocumentStepAssignment::class)->latest('assigned_at'); }
    public function pauses(): HasMany { return $this->hasMany(DocumentStepPause::class); }

    // --- Helpers ------------------------------------------------------

    /** The currently open pause, if the step clock is stopped. */
    public function openPause(): ?DocumentStepPause
    {
        return $this->pauses->firstWhere('resumed_at', null)
            ?? $this->pauses()->whereNull('resumed_at')->first();
    }

    /** Live deadline / traffic-light evaluation (spec §5.7). */
    public function deadlineStatus(): DeadlineStatus
    {
        return app(DocumentStatusService::class)->stepStatus($this);
    }
}

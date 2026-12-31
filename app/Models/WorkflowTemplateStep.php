<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DeadlineMode;
use App\Enums\TimeUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A single ordered step within a template version (spec §5.3).
 */
class WorkflowTemplateStep extends Model
{
    protected $fillable = [
        'workflow_template_version_id',
        'name',
        'description',
        'position',
        'department_id',
        'default_assignee_id',
        'default_role',
        'max_execution_time',
        'time_unit',
        'deadline_mode',
        'warning_threshold_pct',
        'requires_approval',
        'requires_attachment',
        'completion_criteria',
        'reminder_rules',
        'escalation_rules',
    ];

    protected function casts(): array
    {
        return [
            'time_unit' => TimeUnit::class,
            'deadline_mode' => DeadlineMode::class,
            'requires_approval' => 'boolean',
            'requires_attachment' => 'boolean',
            'warning_threshold_pct' => 'integer',
            'reminder_rules' => 'array',
            'escalation_rules' => 'array',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(WorkflowTemplateVersion::class, 'workflow_template_version_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function defaultAssignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'default_assignee_id');
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(WorkflowStepChecklist::class)->orderBy('position');
    }

    /** Max execution time converted to seconds for the deadline engine. */
    public function maxSeconds(): int
    {
        return $this->time_unit->seconds($this->max_execution_time);
    }
}

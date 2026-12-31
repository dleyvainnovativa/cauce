<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DocumentPriority;
use App\Enums\DocumentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Expediente (spec §5.4). Pinned to the template VERSION it was
 * registered with; its step instances are owned entirely by it.
 */
class Document extends Model
{
    /** @use HasFactory<\Database\Factories\DocumentFactory> */
    use HasFactory;

    protected $fillable = [
        'folio', 'title', 'description', 'document_type', 'client_reference',
        'workflow_template_id', 'workflow_template_version_id',
        'priority', 'status', 'current_step_id', 'current_assignee_id',
        'registered_at', 'estimated_completion_at', 'completed_at', 'registered_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => DocumentStatus::class,
            'priority' => DocumentPriority::class,
            'registered_at' => 'datetime',
            'estimated_completion_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    // --- Relationships ------------------------------------------------
    public function template(): BelongsTo { return $this->belongsTo(WorkflowTemplate::class, 'workflow_template_id'); }
    public function version(): BelongsTo { return $this->belongsTo(WorkflowTemplateVersion::class, 'workflow_template_version_id'); }
    public function steps(): HasMany { return $this->hasMany(DocumentWorkflowStep::class)->orderBy('position'); }
    public function currentStep(): BelongsTo { return $this->belongsTo(DocumentWorkflowStep::class, 'current_step_id'); }
    public function currentAssignee(): BelongsTo { return $this->belongsTo(User::class, 'current_assignee_id'); }
    public function comments(): HasMany { return $this->hasMany(DocumentComment::class)->latest(); }
    public function attachments(): HasMany { return $this->hasMany(DocumentAttachment::class); }
    public function activities(): HasMany { return $this->hasMany(ActivityLog::class)->latest(); }
    public function registeredBy(): BelongsTo { return $this->belongsTo(User::class, 'registered_by'); }

    // --- Scopes -------------------------------------------------------
    public function scopeOpen($query)
    {
        return $query->whereIn('status', [DocumentStatus::Active->value, DocumentStatus::Paused->value]);
    }
}

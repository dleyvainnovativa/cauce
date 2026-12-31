<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TemplateVersionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Immutable snapshot of a template's definition (spec §5.3).
 */
class WorkflowTemplateVersion extends Model
{
    protected $fillable = [
        'workflow_template_id',
        'version_number',
        'estimated_duration_minutes',
        'notification_defaults',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'notification_defaults' => 'array',
            'status' => TemplateVersionStatus::class,
            'published_at' => 'datetime',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(WorkflowTemplate::class, 'workflow_template_id');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(WorkflowTemplateStep::class)->orderBy('position');
    }

    public function isDraft(): bool
    {
        return $this->status === TemplateVersionStatus::Draft;
    }

    public function isPublished(): bool
    {
        return $this->status === TemplateVersionStatus::Published;
    }
}

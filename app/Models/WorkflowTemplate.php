<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Logical workflow template (spec §5.3). Its definitions live in
 * immutable versions; `currentVersion` is the one assigned to new docs.
 */
class WorkflowTemplate extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'current_version_id', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(WorkflowTemplateVersion::class)->orderByDesc('version_number');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(WorkflowTemplateVersion::class, 'current_version_id');
    }

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    public function isPublished(): bool
    {
        return $this->current_version_id !== null;
    }
}

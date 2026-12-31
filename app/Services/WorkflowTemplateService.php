<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TemplateVersionStatus;
use App\Models\WorkflowTemplate;
use App\Models\WorkflowTemplateStep;
use App\Models\WorkflowTemplateVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Lifecycle of workflow templates and their versions (spec §5.3).
 *
 * The immutability guarantee lives here: editing a published template
 * never mutates it. Instead you open a NEW draft version (a deep copy of
 * the latest one), edit that, and publish it. Documents reference a
 * concrete version, so in-flight work is unaffected (verified against in
 * Phase 4).
 */
class WorkflowTemplateService
{
    /** Create a template with an empty first draft version. */
    public function createTemplate(array $attributes): WorkflowTemplate
    {
        return DB::transaction(function () use ($attributes) {
            $template = WorkflowTemplate::create([
                'name' => $attributes['name'],
                'slug' => $this->uniqueSlug($attributes['name']),
                'description' => $attributes['description'] ?? null,
                'active' => $attributes['active'] ?? true,
            ]);

            $template->versions()->create([
                'version_number' => 1,
                'estimated_duration_minutes' => $attributes['estimated_duration_minutes'] ?? null,
                'status' => TemplateVersionStatus::Draft,
            ]);

            return $template->refresh();
        });
    }

    /**
     * Open an editable draft. If a draft already exists, it is returned
     * as-is; otherwise the latest version's steps are deep-copied into a
     * fresh draft so the published version stays untouched.
     */
    public function newDraftVersion(WorkflowTemplate $template): WorkflowTemplateVersion
    {
        return DB::transaction(function () use ($template) {
            $existingDraft = $template->versions()
                ->where('status', TemplateVersionStatus::Draft)
                ->first();
            if ($existingDraft) {
                return $existingDraft;
            }

            $latest = $template->versions()->first(); // ordered desc by number
            $nextNumber = ($latest?->version_number ?? 0) + 1;

            $draft = $template->versions()->create([
                'version_number' => $nextNumber,
                'estimated_duration_minutes' => $latest?->estimated_duration_minutes,
                'notification_defaults' => $latest?->notification_defaults,
                'status' => TemplateVersionStatus::Draft,
            ]);

            if ($latest) {
                $this->copySteps($latest, $draft);
            }

            return $draft;
        });
    }

    /**
     * Publish a draft: it becomes the template's current version, and any
     * previously published version is archived.
     */
    public function publish(WorkflowTemplateVersion $version): WorkflowTemplateVersion
    {
        return DB::transaction(function () use ($version) {
            $template = $version->template;

            $template->versions()
                ->where('status', TemplateVersionStatus::Published)
                ->where('id', '!=', $version->id)
                ->update(['status' => TemplateVersionStatus::Archived]);

            $version->update([
                'status' => TemplateVersionStatus::Published,
                'published_at' => now(),
            ]);

            $template->update(['current_version_id' => $version->id]);

            return $version->refresh();
        });
    }

    /** Duplicate a template, copying its latest version into a v1 draft. */
    public function duplicate(WorkflowTemplate $template): WorkflowTemplate
    {
        return DB::transaction(function () use ($template) {
            $copy = $this->createTemplate([
                'name' => $template->name . ' (copia)',
                'description' => $template->description,
                'active' => false,
            ]);

            $source = $template->currentVersion ?? $template->versions()->first();
            if ($source) {
                $this->copySteps($source, $copy->versions()->first());
            }

            return $copy->refresh();
        });
    }

    public function setActive(WorkflowTemplate $template, bool $active): void
    {
        $template->update(['active' => $active]);
    }

    /** Deep-copy every step (and its checklist) from one version to another. */
    private function copySteps(WorkflowTemplateVersion $from, WorkflowTemplateVersion $to): void
    {
        foreach ($from->steps()->with('checklists')->get() as $step) {
            /** @var WorkflowTemplateStep $newStep */
            $newStep = $to->steps()->create($step->only([
                'name', 'description', 'position', 'department_id', 'default_assignee_id',
                'default_role', 'max_execution_time', 'time_unit', 'deadline_mode',
                'warning_threshold_pct', 'requires_approval', 'requires_attachment',
                'completion_criteria', 'reminder_rules', 'escalation_rules',
            ]));

            foreach ($step->checklists as $item) {
                $newStep->checklists()->create($item->only(['label', 'required', 'position']));
            }
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;
        while (WorkflowTemplate::where('slug', $slug)->exists()) {
            $slug = $base . '-' . (++$i);
        }

        return $slug;
    }
}

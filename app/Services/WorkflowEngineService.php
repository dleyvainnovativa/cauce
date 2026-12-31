<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Enums\StepInstanceStatus;
use App\Events\ApprovalRequested;
use App\Events\CorrectionsRequested;
use App\Events\DocumentCompleted;
use App\Events\StepAssigned;
use App\Events\StepCompleted;
use App\Events\StepReassigned;
use App\Models\Document;
use App\Models\DocumentWorkflowStep;
use App\Models\User;
use App\Models\WorkflowTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Centralized workflow execution engine (spec §5.5).
 *
 * Every state transition runs inside a DB transaction and locks the
 * document row (lockForUpdate) first, so two users can't double-advance
 * the same expediente or leave it in an inconsistent state. Future steps
 * stay Pending until their predecessor completes. Every transition is
 * validated here (backend) and recorded via AuditLogService (spec §5.13).
 */
class WorkflowEngineService
{
    public function __construct(
        private readonly BusinessCalendarFactory $calendars,
        private readonly AuditLogService $audit,
        private readonly FolioGenerator $folios,
    ) {
    }

    // =================================================================
    // Registration
    // =================================================================

    /**
     * Register an expediente from a published template version, snapshot
     * its step instances, and activate the first step (spec §5.4/§5.5).
     */
    public function register(array $data): Document
    {
        $template = WorkflowTemplate::active()->findOrFail($data['workflow_template_id']);
        $version = $template->currentVersion;

        if (! $version || ! $version->isPublished()) {
            throw ValidationException::withMessages([
                'workflow_template_id' => 'La plantilla no tiene una versión publicada.',
            ]);
        }

        return DB::transaction(function () use ($data, $template, $version) {
            $document = Document::create([
                'folio' => $this->folios->generate(),
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'document_type' => $data['document_type'] ?? null,
                'client_reference' => $data['client_reference'] ?? null,
                'workflow_template_id' => $template->id,
                'workflow_template_version_id' => $version->id,
                'priority' => $data['priority'] ?? 'normal',
                'status' => DocumentStatus::Active,
                'registered_at' => now(),
                'registered_by' => auth()->id(),
            ]);

            // Snapshot every step (and checklist) from the version.
            $version->loadMissing('steps.checklists');
            foreach ($version->steps as $ts) {
                /** @var DocumentWorkflowStep $step */
                $step = $document->steps()->create([
                    'source_template_step_id' => $ts->id,
                    'name' => $ts->name,
                    'description' => $ts->description,
                    'position' => $ts->position,
                    'department_id' => $ts->department_id,
                    'assigned_to' => $ts->default_assignee_id,
                    'default_role' => $ts->default_role,
                    'max_seconds' => $ts->maxSeconds(),
                    'deadline_mode' => $ts->deadline_mode,
                    'warning_threshold_pct' => $ts->warning_threshold_pct,
                    'requires_approval' => $ts->requires_approval,
                    'requires_attachment' => $ts->requires_attachment,
                    'completion_criteria' => $ts->completion_criteria,
                    'status' => StepInstanceStatus::Pending,
                ]);

                foreach ($ts->checklists as $c) {
                    $step->checklists()->create(['label' => $c->label, 'required' => $c->required, 'position' => $c->position]);
                }
            }

            // Activate the first step.
            $first = $document->steps()->orderBy('position')->first();
            if ($first) {
                $this->activateStep($document, $first);
            }

            $document->estimated_completion_at = $this->projectCompletion($document);
            $document->save();

            $this->audit->record('document.registered', $document, null, "Expediente {$document->folio} registrado.");

            return $document->refresh();
        });
    }

    // =================================================================
    // Transitions
    // =================================================================

    /**
     * Submit the active step. If it requires approval, it moves to
     * PendingApproval; otherwise it completes and the next step activates.
     *
     * @param  array<int>  $completedChecklistIds
     */
    public function submit(DocumentWorkflowStep $step, User $actor, array $completedChecklistIds = []): void
    {
        $this->transition($step, function (Document $document, DocumentWorkflowStep $step) use ($actor, $completedChecklistIds) {
            $this->assertStatus($step, StepInstanceStatus::Active);
            $this->markChecklists($step, $completedChecklistIds, $actor);
            $this->assertCompletable($step);

            if ($step->requires_approval) {
                $step->update(['status' => StepInstanceStatus::PendingApproval]);
                $this->audit->record('step.submitted', $document, $step, "Paso «{$step->name}» enviado a aprobación.", userId: $actor->id);
                event(new ApprovalRequested($step));

                return;
            }

            $this->completeInternal($document, $step, $actor);
        });
    }

    /** Approve a step awaiting approval, completing it and advancing. */
    public function approve(DocumentWorkflowStep $step, User $approver): void
    {
        $this->transition($step, function (Document $document, DocumentWorkflowStep $step) use ($approver) {
            $this->assertStatus($step, StepInstanceStatus::PendingApproval);
            $this->audit->record('step.approved', $document, $step, "Paso «{$step->name}» aprobado.", userId: $approver->id);
            $this->completeInternal($document, $step, $approver);
        });
    }

    /** Reject an approval and send the step back to its assignee. */
    public function requestCorrections(DocumentWorkflowStep $step, User $approver, string $justification): void
    {
        $this->transition($step, function (Document $document, DocumentWorkflowStep $step) use ($approver, $justification) {
            $this->assertStatus($step, StepInstanceStatus::PendingApproval);
            $step->update(['status' => StepInstanceStatus::Active]);
            $this->audit->record('step.corrections_requested', $document, $step,
                "Correcciones solicitadas en «{$step->name}».", justification: $justification, userId: $approver->id);
            event(new CorrectionsRequested($step));
        });
    }

    /** Return the flow to an earlier step for rework (spec §5.3/§5.5). */
    public function returnTo(DocumentWorkflowStep $target, User $actor, string $justification): void
    {
        $this->transition($target, function (Document $document, DocumentWorkflowStep $target) use ($actor, $justification) {
            $current = $document->currentStep;
            if ($current === null || $target->position >= $current->position) {
                $this->fail('Solo se puede regresar a un paso anterior.');
            }

            // Park the current step and re-open the target.
            $current->update(['status' => StepInstanceStatus::Pending, 'started_at' => null, 'due_at' => null, 'is_paused' => false]);
            $this->activateStep($document, $target);

            $this->audit->record('step.returned', $document, $target,
                "Expediente regresado a «{$target->name}».", justification: $justification, userId: $actor->id);
        });
    }

    public function reassign(DocumentWorkflowStep $step, User $newUser, User $actor, ?string $note = null): void
    {
        $this->transition($step, function (Document $document, DocumentWorkflowStep $step) use ($newUser, $actor, $note) {
            $step->assignments()->whereNull('unassigned_at')->update(['unassigned_at' => now()]);
            $step->assignments()->create([
                'user_id' => $newUser->id, 'assigned_by' => $actor->id, 'assigned_at' => now(), 'note' => $note,
            ]);
            $step->update(['assigned_to' => $newUser->id]);

            if ($document->current_step_id === $step->id) {
                $document->update(['current_assignee_id' => $newUser->id]);
            }

            $this->audit->record('step.reassigned', $document, $step,
                "Paso «{$step->name}» reasignado a {$newUser->name}.", userId: $actor->id);
            event(new StepReassigned($step, $newUser));
        });
    }

    public function pause(DocumentWorkflowStep $step, User $actor, ?string $reason = null): void
    {
        $this->transition($step, function (Document $document, DocumentWorkflowStep $step) use ($actor, $reason) {
            if ($step->is_paused) {
                $this->fail('El paso ya está en pausa.');
            }
            $step->pauses()->create(['paused_at' => now(), 'reason' => $reason, 'paused_by' => $actor->id]);
            $step->update(['is_paused' => true]);

            if ($document->current_step_id === $step->id) {
                $document->update(['status' => DocumentStatus::Paused]);
            }
            $this->audit->record('step.paused', $document, $step, "Paso «{$step->name}» pausado.", justification: $reason, userId: $actor->id);
        });
    }

    public function resume(DocumentWorkflowStep $step, User $actor): void
    {
        $this->transition($step, function (Document $document, DocumentWorkflowStep $step) use ($actor) {
            if (! $step->is_paused) {
                $this->fail('El paso no está en pausa.');
            }
            $step->pauses()->whereNull('resumed_at')->update(['resumed_at' => now()]);
            $step->update(['is_paused' => false]);

            if ($document->status === DocumentStatus::Paused && $document->current_step_id === $step->id) {
                $document->update(['status' => DocumentStatus::Active]);
            }
            $this->audit->record('step.resumed', $document, $step, "Paso «{$step->name}» reanudado.", userId: $actor->id);
        });
    }

    public function cancel(Document $document, User $actor, string $justification): void
    {
        DB::transaction(function () use ($document, $actor, $justification) {
            $locked = Document::whereKey($document->id)->lockForUpdate()->firstOrFail();
            $locked->update(['status' => DocumentStatus::Cancelled]);
            $this->audit->record('document.cancelled', $locked, null, "Expediente {$locked->folio} cancelado.", justification: $justification, userId: $actor->id);
        });
    }

    // =================================================================
    // Internals
    // =================================================================

    /** Run $work inside a transaction with the parent document locked. */
    private function transition(DocumentWorkflowStep $step, callable $work): void
    {
        DB::transaction(function () use ($step, $work) {
            // Lock the document row to serialize concurrent transitions.
            $document = Document::whereKey($step->document_id)->lockForUpdate()->firstOrFail();
            $step->refresh();
            $work($document, $step);
        });
    }

    private function activateStep(Document $document, DocumentWorkflowStep $step): void
    {
        $svc = $this->calendars->serviceFor($step->department_id);
        $due = $svc->deadline(now(), (int) $step->max_seconds, $step->deadline_mode);

        $step->update([
            'status' => StepInstanceStatus::Active,
            'started_at' => now(),
            'due_at' => $due,
            'is_paused' => false,
        ]);

        if ($step->assigned_to) {
            $step->assignments()->create(['user_id' => $step->assigned_to, 'assigned_at' => now()]);
        }

        $document->update([
            'current_step_id' => $step->id,
            'current_assignee_id' => $step->assigned_to,
            'status' => DocumentStatus::Active,
        ]);

        $this->audit->record('step.activated', $document, $step, "Paso «{$step->name}» activado.");

        if ($step->assigned_to) {
            event(new StepAssigned($step));
        }
    }

    private function completeInternal(Document $document, DocumentWorkflowStep $step, User $actor): void
    {
        $step->update([
            'status' => StepInstanceStatus::Completed,
            'completed_at' => now(),
            'completed_by' => $actor->id,
        ]);
        $this->audit->record('step.completed', $document, $step, "Paso «{$step->name}» completado.", userId: $actor->id);
        event(new StepCompleted($step));

        $this->advance($document, $step);
    }

    /** Activate the next pending step, or close the document if none remain. */
    private function advance(Document $document, DocumentWorkflowStep $completed): void
    {
        $next = $document->steps()
            ->where('position', '>', $completed->position)
            ->where('status', StepInstanceStatus::Pending->value)
            ->orderBy('position')
            ->first();

        if ($next) {
            $this->activateStep($document, $next);

            return;
        }

        $document->update([
            'status' => DocumentStatus::Completed,
            'completed_at' => now(),
            'current_step_id' => null,
            'current_assignee_id' => null,
        ]);
        $this->audit->record('document.completed', $document, null, "Expediente {$document->folio} concluido.");
        event(new DocumentCompleted($document));
    }

    /** @param array<int> $completedChecklistIds */
    private function markChecklists(DocumentWorkflowStep $step, array $completedChecklistIds, User $actor): void
    {
        if (empty($completedChecklistIds)) {
            return;
        }
        $step->checklists()->whereIn('id', $completedChecklistIds)->update([
            'completed' => true, 'completed_at' => now(), 'completed_by' => $actor->id,
        ]);
        $step->load('checklists');
    }

    private function assertCompletable(DocumentWorkflowStep $step): void
    {
        $pendingRequired = $step->checklists()->where('required', true)->where('completed', false)->count();
        if ($pendingRequired > 0) {
            $this->fail('Faltan elementos obligatorios del checklist.');
        }

        if ($step->requires_attachment) {
            $hasAttachment = $step->document->attachments()
                ->where(fn ($q) => $q->whereNull('document_workflow_step_id')->orWhere('document_workflow_step_id', $step->id))
                ->exists();
            if (! $hasAttachment) {
                $this->fail('Este paso requiere al menos un anexo.');
            }
        }
    }

    private function assertStatus(DocumentWorkflowStep $step, StepInstanceStatus $expected): void
    {
        if ($step->status !== $expected) {
            $this->fail("El paso no está en estado «{$expected->label()}».");
        }
    }

    /**
     * Raise a business-rule failure as a ValidationException, so the
     * framework redirects back with the message (shown as a toast) instead
     * of rendering a 422 error page.
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['workflow' => $message]);
    }

    /** Project the final completion time by chaining each step's budget. */
    private function projectCompletion(Document $document): \DateTimeInterface
    {
        $cursor = now();
        foreach ($document->steps as $step) {
            if ($step->status === StepInstanceStatus::Completed) {
                continue;
            }
            $svc = $this->calendars->serviceFor($step->department_id);
            $cursor = $svc->deadline($cursor, (int) $step->max_seconds, $step->deadline_mode);
        }

        return $cursor;
    }
}

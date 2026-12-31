<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\StepInstanceStatus;
use App\Enums\StepStatus;
use App\Models\Document;
use App\Models\DocumentWorkflowStep;
use App\Models\Setting;
use App\Models\User;
use App\Support\Deadlines\DeadlineStatus;
use Illuminate\Support\Collection;

/**
 * Resolves the live deadline / traffic-light status of a step instance
 * (spec §5.7), combining the Phase 2 deadline engine with the step's
 * operational state and its authorized pauses.
 */
class DocumentStatusService
{
    public function __construct(private readonly BusinessCalendarFactory $calendars)
    {
    }

    public function stepStatus(DocumentWorkflowStep $step): DeadlineStatus
    {
        $svc = $this->calendars->serviceFor($step->department_id);
        $mode = $step->deadline_mode;
        $warning = (float) ($step->warning_threshold_pct ?? Setting::get('warning_threshold_pct', 75));

        $completed = $step->status === StepInstanceStatus::Completed;
        $waiting = $step->status === StepInstanceStatus::Pending || $step->is_paused;

        // A step that never started has consumed nothing; "now" stands in
        // for start so consumed = 0 (and `waiting` forces gray anyway).
        $start = $step->started_at ?? now();
        $asOf = $completed ? ($step->completed_at ?? now()) : now();

        // Build pause intervals [from, to] for the engine.
        $pauses = [];
        foreach ($step->pauses as $p) {
            $pauses[] = [$p->paused_at, $p->resumed_at ?? now()];
        }

        return $svc->evaluate(
            start: $start,
            durationSeconds: (int) $step->max_seconds,
            mode: $mode,
            asOf: $asOf,
            pauses: $pauses,
            completed: $completed,
            waiting: $waiting,
            warningPct: $warning,
        );
    }

    // =================================================================
    // Aggregations for the dashboard, monitor and "Mis pendientes"
    // =================================================================

    /**
     * Open documents with their current step and resolved traffic light.
     * @return Collection<int, array{document:Document, status:?DeadlineStatus}>
     */
    public function classifyOpenDocuments(): Collection
    {
        return Document::open()
            ->with(['currentStep.department', 'currentStep.pauses', 'currentAssignee', 'template'])
            ->get()
            ->map(fn (Document $d) => [
                'document' => $d,
                'status' => $d->currentStep ? $this->stepStatus($d->currentStep) : null,
            ]);
    }

    /**
     * KPI counts for the dashboard / monitor (spec §5.1).
     * Pass a precomputed $rows (from classifyOpenDocuments) to avoid
     * re-querying — the dashboard/monitor compute it once and share it.
     */
    public function summary(?Collection $rows = null): array
    {
        $rows ??= $this->classifyOpenDocuments();
        $count = fn (StepStatus $s) => $rows->filter(fn ($r) => $r['status']?->status === $s)->count();

        return [
            'activos' => $rows->count(),
            'enTiempo' => $count(StepStatus::Green),
            'porVencer' => $count(StepStatus::Amber),
            'vencidos' => $count(StepStatus::Red),
            'enEspera' => $count(StepStatus::Gray),
        ];
    }

    /** Open documents ranked by urgency (most overdue / soonest first). */
    public function prioritized(int $limit = 50, ?Collection $rows = null): Collection
    {
        return ($rows ?? $this->classifyOpenDocuments())
            ->filter(fn ($r) => $r['status'] !== null)
            ->sortBy(fn ($r) => $r['status']->remainingSeconds)
            ->take($limit)
            ->values();
    }

    /** Per-department workload with status mix, for the dashboard bars. */
    public function workloadByDepartment(?Collection $rows = null): Collection
    {
        return ($rows ?? $this->classifyOpenDocuments())
            ->filter(fn ($r) => $r['document']->currentStep?->department)
            ->groupBy(fn ($r) => $r['document']->currentStep->department->name)
            ->map(function (Collection $group, string $name) {
                $total = $group->count();
                $pct = fn (StepStatus $s) => $total
                    ? (int) round($group->filter(fn ($r) => $r['status']?->status === $s)->count() / $total * 100)
                    : 0;

                return [
                    'nombre' => $name,
                    'total' => $total,
                    'green' => $pct(StepStatus::Green),
                    'amber' => $pct(StepStatus::Amber),
                    'red' => $pct(StepStatus::Red),
                ];
            })
            ->sortByDesc('total')
            ->values();
    }

    /**
     * A user's open assigned steps, sorted by urgency ("Mis pendientes").
     * @return Collection<int, array{step:DocumentWorkflowStep, status:DeadlineStatus}>
     */
    public function pendientesFor(User $user): Collection
    {
        return DocumentWorkflowStep::query()
            ->whereIn('status', [StepInstanceStatus::Active->value, StepInstanceStatus::PendingApproval->value])
            ->where('assigned_to', $user->id)
            ->whereHas('document', fn ($q) => $q->open())
            ->with(['document', 'department', 'pauses'])
            ->get()
            ->map(fn (DocumentWorkflowStep $step) => ['step' => $step, 'status' => $this->stepStatus($step)])
            ->sortBy(fn ($r) => $r['status']->remainingSeconds)
            ->values();
    }
}

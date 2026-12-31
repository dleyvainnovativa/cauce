<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DeadlineMode;
use App\Enums\DocumentStatus;
use App\Enums\StepInstanceStatus;
use App\Enums\StepStatus;
use App\Models\Document;
use App\Models\DocumentStepPause;
use App\Models\DocumentWorkflowStep;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Reports & bottleneck analysis (spec §5.12).
 *
 * "Actual vs expected" is computed honestly: actual time is the WORKING
 * time consumed between a step's start and completion (minus authorized
 * pauses), via the same Phase 2 deadline engine that set the deadline —
 * so the comparison is apples-to-apples, not wall-clock vs business hours.
 *
 * Filters (all optional): from, to (dates on the relevant timestamp),
 * department_id, employee_id, document_type, template_id, status.
 */
class WorkflowReportService
{
    public function __construct(
        private readonly BusinessCalendarFactory $calendars,
        private readonly DocumentStatusService $status,
    ) {
    }

    // =================================================================
    // Headline KPIs
    // =================================================================

    public function summary(array $f): array
    {
        $docs = $this->completedDocs($f)->get();
        $completion = $docs->map(fn (Document $d) => $this->docWorkingSeconds($d))->filter()->values();

        $steps = $this->completedSteps($f)->with(['pauses', 'department'])->get();
        $onTime = 0;
        $delayTotal = 0;
        $delayCount = 0;
        foreach ($steps as $s) {
            [$actual, $expected] = $this->stepActualExpected($s);
            if ($actual <= $expected) {
                $onTime++;
            } else {
                $delayTotal += $actual - $expected;
                $delayCount++;
            }
        }

        return [
            'completedDocs' => $docs->count(),
            'completedSteps' => $steps->count(),
            'avgCompletionSeconds' => $completion->isNotEmpty() ? (int) round($completion->avg()) : null,
            'onTimePct' => $steps->count() ? (int) round($onTime / $steps->count() * 100) : null,
            'avgDelaySeconds' => $delayCount ? (int) round($delayTotal / $delayCount) : 0,
        ];
    }

    // =================================================================
    // Per-step performance (actual vs expected, most delayed)
    // =================================================================

    /** @return Collection<int, array> one row per distinct step name */
    public function stepPerformance(array $f): Collection
    {
        $steps = $this->completedSteps($f)->with(['pauses'])->get();

        return $steps->groupBy('name')->map(function (Collection $group, string $name) {
            $actuals = [];
            $expecteds = [];
            foreach ($group as $s) {
                [$a, $e] = $this->stepActualExpected($s);
                $actuals[] = $a;
                $expecteds[] = $e;
            }
            $avgActual = (int) round(array_sum($actuals) / max(1, count($actuals)));
            $avgExpected = (int) round(array_sum($expecteds) / max(1, count($expecteds)));

            return [
                'name' => $name,
                'count' => $group->count(),
                'avgActual' => $avgActual,
                'avgExpected' => $avgExpected,
                'avgOverrun' => $avgActual - $avgExpected,
            ];
        })->sortByDesc('avgOverrun')->values();
    }

    /** Steps most frequently late (bottlenecks). */
    public function mostDelayed(array $f, int $limit = 10): Collection
    {
        return $this->stepPerformance($f)->take($limit)->values();
    }

    // =================================================================
    // Current load / overdue breakdowns
    // =================================================================

    public function overdueByDepartment(array $f): Collection
    {
        return $this->openStepsRed($f)
            ->groupBy(fn ($s) => $s->department?->name ?? 'Sin área')
            ->map(fn (Collection $g, string $name) => ['name' => $name, 'count' => $g->count()])
            ->sortByDesc('count')->values();
    }

    public function overdueByEmployee(array $f): Collection
    {
        return $this->openStepsRed($f)
            ->groupBy(fn ($s) => $s->assignee?->name ?? 'Sin asignar')
            ->map(fn (Collection $g, string $name) => ['name' => $name, 'count' => $g->count()])
            ->sortByDesc('count')->values();
    }

    public function employeeWorkload(array $f): Collection
    {
        return $this->openSteps($f)->with('assignee')->get()
            ->groupBy(fn ($s) => $s->assignee?->name ?? 'Sin asignar')
            ->map(fn (Collection $g, string $name) => ['name' => $name, 'count' => $g->count()])
            ->sortByDesc('count')->values();
    }

    // =================================================================
    // Trend + delay reasons
    // =================================================================

    /** Weekly completed-document counts across the range. */
    public function completionTrend(array $f): Collection
    {
        return $this->completedDocs($f)->get()
            ->groupBy(fn (Document $d) => $d->completed_at?->startOfWeek()->format('Y-m-d'))
            ->map(fn (Collection $g, string $week) => ['week' => $week, 'count' => $g->count()])
            ->sortKeys()->values();
    }

    /** Top recorded reasons for pauses + correction requests (spec §5.12). */
    public function delayReasons(array $f, int $limit = 10): Collection
    {
        $query = DocumentStepPause::query()->whereNotNull('reason');
        if (! empty($f['from'])) {
            $query->whereDate('paused_at', '>=', $f['from']);
        }
        if (! empty($f['to'])) {
            $query->whereDate('paused_at', '<=', $f['to']);
        }

        return $query->get()
            ->groupBy(fn ($p) => mb_strtolower(trim($p->reason)))
            ->map(fn (Collection $g) => ['reason' => $g->first()->reason, 'count' => $g->count()])
            ->sortByDesc('count')->take($limit)->values();
    }

    // =================================================================
    // Query builders + filters
    // =================================================================

    private function completedDocs(array $f): Builder
    {
        $q = Document::query()->where('status', DocumentStatus::Completed->value)->whereNotNull('completed_at');
        $this->applyRange($q, $f, 'completed_at');
        $this->applyDocFilters($q, $f);

        return $q;
    }

    private function completedSteps(array $f): Builder
    {
        $q = DocumentWorkflowStep::query()
            ->where('status', StepInstanceStatus::Completed->value)
            ->whereNotNull('started_at')->whereNotNull('completed_at');
        $this->applyRange($q, $f, 'completed_at');
        $this->applyStepFilters($q, $f);

        return $q;
    }

    private function openSteps(array $f): Builder
    {
        $q = DocumentWorkflowStep::query()
            ->whereIn('status', [StepInstanceStatus::Active->value, StepInstanceStatus::PendingApproval->value])
            ->whereHas('document', fn ($d) => $d->open());
        $this->applyStepFilters($q, $f);

        return $q;
    }

    /** Currently-overdue open steps (deadline status red). */
    private function openStepsRed(array $f): Collection
    {
        return $this->openSteps($f)->with(['department', 'assignee', 'pauses', 'document'])->get()
            ->filter(fn ($s) => $this->status->stepStatus($s)->status === StepStatus::Red)
            ->values();
    }

    private function applyRange(Builder $q, array $f, string $column): void
    {
        if (! empty($f['from'])) {
            $q->whereDate($column, '>=', $f['from']);
        }
        if (! empty($f['to'])) {
            $q->whereDate($column, '<=', $f['to']);
        }
    }

    private function applyStepFilters(Builder $q, array $f): void
    {
        if (! empty($f['department_id'])) {
            $q->where('department_id', $f['department_id']);
        }
        if (! empty($f['employee_id'])) {
            $q->where(fn ($w) => $w->where('assigned_to', $f['employee_id'])->orWhere('completed_by', $f['employee_id']));
        }
        if (! empty($f['template_id']) || ! empty($f['document_type']) || ! empty($f['status'])) {
            $q->whereHas('document', fn ($d) => $this->applyDocFilters($d, $f));
        }
    }

    private function applyDocFilters(Builder $q, array $f): void
    {
        if (! empty($f['template_id'])) {
            $q->where('workflow_template_id', $f['template_id']);
        }
        if (! empty($f['document_type'])) {
            $q->where('document_type', $f['document_type']);
        }
        if (! empty($f['status'])) {
            $q->where('status', $f['status']);
        }
        if (! empty($f['department_id']) && $q->getModel() instanceof Document) {
            // documents filtered by the department of any of their steps
            $q->whereHas('steps', fn ($s) => $s->where('department_id', $f['department_id']));
        }
    }

    // =================================================================
    // Working-time helpers (via the Phase 2 engine)
    // =================================================================

    /** @return array{0:int,1:int} [actualSeconds, expectedSeconds] */
    private function stepActualExpected(DocumentWorkflowStep $s): array
    {
        $svc = $this->calendars->serviceFor($s->department_id);
        $pauses = $s->pauses->map(fn ($p) => [$p->paused_at, $p->resumed_at ?? $p->paused_at])->all();
        $actual = $s->started_at && $s->completed_at
            ? $svc->consumedSeconds($s->started_at, $s->completed_at, $s->deadline_mode ?? DeadlineMode::Business, $pauses)
            : 0;

        return [$actual, (int) $s->max_seconds];
    }

    private function docWorkingSeconds(Document $d): int
    {
        if (! $d->registered_at || ! $d->completed_at) {
            return 0;
        }
        $svc = $this->calendars->serviceFor(null);

        return $svc->consumedSeconds($d->registered_at, $d->completed_at, DeadlineMode::Business, []);
    }

    /** Human-readable duration for report tables. */
    public static function humanDuration(?int $seconds): string
    {
        if ($seconds === null) {
            return '—';
        }
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        if ($h >= 8) {
            $days = round($h / 8, 1); // working days of 8h

            return "{$days} d háb.";
        }

        return $h > 0 ? "{$h} h {$m} m" : "{$m} min";
    }
}

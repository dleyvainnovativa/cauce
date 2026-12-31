<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\NotificationEvent;
use App\Enums\StepInstanceStatus;
use App\Enums\StepStatus;
use App\Models\DocumentWorkflowStep;
use App\Services\DocumentStatusService;
use App\Services\NotificationService;
use Illuminate\Console\Command;

/**
 * Scheduler job (spec §5.6/§5.9): scans open steps and emits upcoming /
 * overdue deadline notifications. Idempotent — the delivery event_key is
 * per-step, so a repeated scan never re-sends. Bounded batch to stay
 * within Hostinger cron limits (spec §3).
 */
class ScanDeadlinesCommand extends Command
{
    protected $signature = 'cauce:scan-deadlines {--limit=500}';
    protected $description = 'Detecta plazos próximos y vencidos y genera notificaciones.';

    public function handle(DocumentStatusService $status, NotificationService $notifications): int
    {
        $steps = DocumentWorkflowStep::query()
            ->whereIn('status', [StepInstanceStatus::Active->value, StepInstanceStatus::PendingApproval->value])
            ->where('is_paused', false)
            ->whereHas('document', fn ($q) => $q->open())
            ->with(['document', 'department', 'pauses', 'assignee'])
            ->limit((int) $this->option('limit'))
            ->get();

        $upcoming = 0;
        $overdue = 0;

        foreach ($steps as $step) {
            $ds = $status->stepStatus($step);
            $ctx = ['folio' => $step->document->folio, 'step' => $step->name];

            if ($ds->status === StepStatus::Red) {
                $notifications->notify(NotificationEvent::Overdue, [$step->assignee], "overdue:{$step->id}", $ctx, $step->document, $step);
                $overdue++;
            } elseif ($ds->status === StepStatus::Amber) {
                $notifications->notify(NotificationEvent::DeadlineUpcoming, [$step->assignee], "upcoming:{$step->id}", $ctx, $step->document, $step);
                $upcoming++;
            }
        }

        $this->info("Escaneados {$steps->count()} pasos · próximos: {$upcoming} · vencidos: {$overdue}");

        return self::SUCCESS;
    }
}

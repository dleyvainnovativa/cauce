<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\NotificationChannel;
use App\Enums\NotificationEvent;
use App\Enums\StepInstanceStatus;
use App\Enums\UserRole;
use App\Models\DocumentWorkflowStep;
use App\Models\EscalationRule;
use App\Models\User;
use App\Services\DocumentStatusService;
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

/**
 * Scheduler job (spec §5.10): evaluates configurable escalation rules
 * against open steps and notifies the configured recipients on the
 * configured channels. Idempotent per (rule, step) via the event_key.
 */
class ProcessEscalationsCommand extends Command
{
    protected $signature = 'cauce:process-escalations {--limit=500}';
    protected $description = 'Aplica las reglas de escalamiento a los pasos abiertos.';

    public function handle(DocumentStatusService $status, NotificationService $notifications): int
    {
        $rules = EscalationRule::active()->orderBy('level')->get();
        if ($rules->isEmpty()) {
            $this->info('Sin reglas de escalamiento activas.');

            return self::SUCCESS;
        }

        $steps = DocumentWorkflowStep::query()
            ->whereIn('status', [StepInstanceStatus::Active->value, StepInstanceStatus::PendingApproval->value])
            ->where('is_paused', false)
            ->whereHas('document', fn ($q) => $q->open())
            ->with(['document', 'department.supervisor', 'pauses', 'assignee'])
            ->limit((int) $this->option('limit'))
            ->get();

        $fired = 0;
        foreach ($steps as $step) {
            $ds = $status->stepStatus($step);

            foreach ($rules as $rule) {
                if ($rule->department_id && $rule->department_id !== $step->department_id) {
                    continue;
                }
                if (! $this->triggered($rule, $ds)) {
                    continue;
                }

                $recipients = $this->recipients($rule->recipient, $step);
                $channels = array_values(array_filter(array_map(
                    fn ($c) => NotificationChannel::tryFrom($c),
                    $rule->channels ?? [],
                )));
                if (empty($recipients) || empty($channels)) {
                    continue;
                }

                $notifications->notify(
                    NotificationEvent::Overdue,
                    $recipients,
                    "escalation:{$rule->id}:{$step->id}",
                    ['folio' => $step->document->folio, 'step' => $step->name],
                    $step->document,
                    $step,
                    $channels, // escalation channels override user prefs
                );
                $fired++;
            }
        }

        $this->info("Escalamientos disparados: {$fired}");

        return self::SUCCESS;
    }

    private function triggered(EscalationRule $rule, \App\Support\Deadlines\DeadlineStatus $ds): bool
    {
        return match ($rule->trigger_type) {
            'elapsed_pct' => $ds->elapsedPct >= $rule->trigger_value,
            'overdue_seconds' => $ds->overdue && abs($ds->remainingSeconds) >= $rule->trigger_value,
            default => false,
        };
    }

    /** @return array<int, User|null> */
    private function recipients(string $recipient, DocumentWorkflowStep $step): array
    {
        return match ($recipient) {
            'responsible' => [$step->assignee],
            'supervisor' => [$step->department?->supervisor],
            'notario' => User::role(UserRole::Notario->value)->get()->all(),
            'admin' => User::role(UserRole::Administrador->value)->get()->all(),
            default => [],
        };
    }
}

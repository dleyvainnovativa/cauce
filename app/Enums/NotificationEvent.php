<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The notifiable events (spec §5.9). Each carries its own es-MX message
 * templates. Push bodies deliberately omit the document title / client
 * (confidential) and use only folio + step name (spec §5.9).
 *
 * $ctx keys used by templates: folio, step, actor, target.
 */
enum NotificationEvent: string
{
    case StepAssigned = 'step.assigned';
    case DeadlineUpcoming = 'deadline.upcoming';
    case DeadlineReached = 'deadline.reached';
    case Overdue = 'deadline.overdue';
    case TaskReassigned = 'step.reassigned';
    case ApprovalRequested = 'step.approval_requested';
    case CorrectionsRequested = 'step.corrections_requested';
    case StepCompleted = 'step.completed';
    case DocumentCompleted = 'document.completed';

    public function label(): string
    {
        return match ($this) {
            self::StepAssigned => 'Nueva tarea asignada',
            self::DeadlineUpcoming => 'Plazo próximo a vencer',
            self::DeadlineReached => 'Plazo alcanzado',
            self::Overdue => 'Tarea vencida',
            self::TaskReassigned => 'Tarea reasignada',
            self::ApprovalRequested => 'Aprobación solicitada',
            self::CorrectionsRequested => 'Correcciones solicitadas',
            self::StepCompleted => 'Paso completado',
            self::DocumentCompleted => 'Expediente concluido',
        };
    }

    public function title(): string
    {
        return $this->label();
    }

    /** Full body for in-app / email (folio + step; no client names). */
    public function body(array $ctx): string
    {
        $folio = $ctx['folio'] ?? '';
        $step = $ctx['step'] ?? '';

        return match ($this) {
            self::StepAssigned => "Se te asignó «{$step}» en el expediente {$folio}.",
            self::DeadlineUpcoming => "El paso «{$step}» del expediente {$folio} está por vencer.",
            self::DeadlineReached => "El paso «{$step}» del expediente {$folio} alcanzó su plazo.",
            self::Overdue => "El paso «{$step}» del expediente {$folio} está vencido.",
            self::TaskReassigned => "Se te reasignó «{$step}» en el expediente {$folio}.",
            self::ApprovalRequested => "«{$step}» del expediente {$folio} espera tu aprobación.",
            self::CorrectionsRequested => "Se solicitaron correcciones en «{$step}» del expediente {$folio}.",
            self::StepCompleted => "Se completó «{$step}» en el expediente {$folio}.",
            self::DocumentCompleted => "El expediente {$folio} se concluyó.",
        };
    }

    /** Push preview — same here since folio + step are not confidential. */
    public function pushBody(array $ctx): string
    {
        return $this->body($ctx);
    }
}

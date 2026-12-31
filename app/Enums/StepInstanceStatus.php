<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Operational status of a document's step instance (spec §5.5). Distinct
 * from the deadline (traffic-light) status — this is "where in the flow",
 * StepStatus is "how is time going". Resolved together by
 * DocumentStatusService.
 */
enum StepInstanceStatus: string
{
    case Pending = 'pending';                   // future step, prerequisites not met
    case Active = 'active';                     // in progress
    case PendingApproval = 'pending_approval';  // submitted, awaiting approval
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Active => 'En curso',
            self::PendingApproval => 'Por aprobar',
            self::Completed => 'Completado',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::Active || $this === self::PendingApproval;
    }
}

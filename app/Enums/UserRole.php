<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * System roles (spec §4). Used for RBAC together with Spatie
 * Laravel Permission — seed one Spatie role per case.
 */
enum UserRole: string
{
    case Administrador = 'administrador';
    case Notario       = 'notario';        // Notario / Director
    case Supervisor    = 'supervisor';     // Supervisor de área
    case Colaborador   = 'colaborador';
    case Monitor       = 'monitor';        // read-only TV display account

    public function label(): string
    {
        return match ($this) {
            self::Administrador => 'Administrador',
            self::Notario       => 'Notario / Director',
            self::Supervisor    => 'Supervisor de área',
            self::Colaborador   => 'Colaborador',
            self::Monitor       => 'Monitor',
        };
    }

    /** Roles that may see confidential document content. */
    public function canSeeConfidential(): bool
    {
        return $this !== self::Monitor;
    }
}

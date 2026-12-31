<?php

declare(strict_types=1);

namespace App\Enums;

/** Lifecycle of an expediente (spec §5.4). */
enum DocumentStatus: string
{
    case Active = 'active';       // en proceso
    case Paused = 'paused';       // en pausa autorizada
    case Completed = 'completed'; // concluido
    case Cancelled = 'cancelled'; // cancelado

    public function label(): string
    {
        return match ($this) {
            self::Active => 'En proceso',
            self::Paused => 'En pausa',
            self::Completed => 'Concluido',
            self::Cancelled => 'Cancelado',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::Active || $this === self::Paused;
    }
}

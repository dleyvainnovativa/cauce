<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Unit for a step's maximum execution time (spec §5.3). Converts to the
 * seconds the DeadlineCalculationService (Phase 2) consumes.
 */
enum TimeUnit: string
{
    case Minutes = 'minutes';
    case Hours = 'hours';
    case Days = 'days';

    public function label(): string
    {
        return match ($this) {
            self::Minutes => 'Minutos',
            self::Hours => 'Horas',
            self::Days => 'Días',
        };
    }

    /** Seconds in one unit. A "day" here means a working day of 8 hours. */
    public function seconds(int $value): int
    {
        return $value * match ($this) {
            self::Minutes => 60,
            self::Hours => 3600,
            self::Days => 8 * 3600,
        };
    }
}

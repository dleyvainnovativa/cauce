<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * How a step's maximum execution time is counted (spec §5.3, §5.6).
 *
 *  - Business: only working time (office hours, minus lunch, weekends,
 *    holidays) counts toward the deadline.
 *  - Calendar: wall-clock time counts continuously (24/7).
 */
enum DeadlineMode: string
{
    case Business = 'business'; // horas hábiles
    case Calendar = 'calendar'; // horas naturales

    public function label(): string
    {
        return match ($this) {
            self::Business => 'Horas hábiles',
            self::Calendar => 'Horas naturales',
        };
    }
}

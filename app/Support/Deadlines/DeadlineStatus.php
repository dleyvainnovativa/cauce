<?php

declare(strict_types=1);

namespace App\Support\Deadlines;

use App\Enums\StepStatus;
use DateTimeImmutable;

/**
 * Immutable snapshot of where a step stands against its deadline,
 * returned by DeadlineCalculationService::evaluate(). Carries both the
 * numbers (for reports / the monitor feed) and the resolved traffic
 * light (spec §5.7).
 */
final class DeadlineStatus
{
    public function __construct(
        public readonly int $durationSeconds,
        public readonly int $consumedSeconds,
        public readonly int $remainingSeconds, // negative when overdue
        public readonly float $elapsedPct,
        public readonly StepStatus $status,
        public readonly bool $overdue,
        public readonly ?DateTimeImmutable $projectedDeadline,
    ) {
    }

    public function isGreen(): bool { return $this->status === StepStatus::Green; }
    public function isAmber(): bool { return $this->status === StepStatus::Amber; }
    public function isRed(): bool { return $this->status === StepStatus::Red; }

    /**
     * Human-readable remaining time, e.g. "35 min", "2 h 10 m", or
     * "+5 h 20 m" when overdue. For UI and the monitor feed.
     */
    public function humanRemaining(): string
    {
        $s = abs($this->remainingSeconds);
        $h = intdiv($s, 3600);
        $m = intdiv($s % 3600, 60);
        $core = $h > 0 ? ($m > 0 ? "{$h} h {$m} m" : "{$h} h") : "{$m} min";

        return $this->overdue ? "+{$core}" : $core;
    }
}

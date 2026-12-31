<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DeadlineMode;
use App\Enums\StepStatus;
use App\Support\Deadlines\BusinessHoursCalculator;
use App\Support\Deadlines\DeadlineStatus;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Centralized, server-side deadline calculation (spec §5.6).
 *
 * All deadline math in the app goes through this service so the rules
 * live in exactly one place. It handles both modes, authorized pauses
 * and extensions, and resolves the traffic-light status.
 *
 * A pause is an interval [from, to] during which the clock was stopped
 * (authorized pause, or waiting on an external dependency). Paused time
 * is subtracted from consumed time in whichever mode applies.
 *
 * @phpstan-type Pause array{0:DateTimeInterface,1:DateTimeInterface}
 */
final class DeadlineCalculationService
{
    public function __construct(private readonly BusinessHoursCalculator $calculator)
    {
    }

    /**
     * The deadline timestamp for a step that starts at $start and may
     * consume $durationSeconds of working/calendar time, with no pauses
     * applied. Extensions are modelled by increasing $durationSeconds.
     */
    public function deadline(DateTimeInterface $start, int $durationSeconds, DeadlineMode $mode): DateTimeImmutable
    {
        return $mode === DeadlineMode::Business
            ? $this->calculator->addBusinessSeconds($start, $durationSeconds)
            : DateTimeImmutable::createFromInterface($start)
                ->setTimezone($this->calculator->calendar()->timezone())
                ->modify("+{$durationSeconds} seconds");
    }

    /**
     * Seconds consumed between $start and $asOf in the given mode, minus
     * any paused time overlapping that interval.
     *
     * @param  array<int, array{0:DateTimeInterface,1:DateTimeInterface}>  $pauses
     */
    public function consumedSeconds(
        DateTimeInterface $start,
        DateTimeInterface $asOf,
        DeadlineMode $mode,
        array $pauses = [],
    ): int {
        $gross = $this->span($start, $asOf, $mode);

        $paused = 0;
        foreach ($pauses as [$pFrom, $pTo]) {
            // Clip each pause to [start, asOf] before measuring it.
            $lo = $pFrom > $start ? $pFrom : $start;
            $hi = $pTo < $asOf ? $pTo : $asOf;
            if ($hi > $lo) {
                $paused += $this->span($lo, $hi, $mode);
            }
        }

        return max(0, $gross - $paused);
    }

    /**
     * Full evaluation of a step's deadline position, including the
     * resolved traffic light (spec §5.7). `completed` / `waiting`
     * override the deadline color.
     *
     * @param  array<int, array{0:DateTimeInterface,1:DateTimeInterface}>  $pauses
     */
    public function evaluate(
        DateTimeInterface $start,
        int $durationSeconds,
        DeadlineMode $mode,
        DateTimeInterface $asOf,
        array $pauses = [],
        bool $completed = false,
        bool $waiting = false,
        float $warningPct = 75.0,
    ): DeadlineStatus {
        $consumed = $this->consumedSeconds($start, $asOf, $mode, $pauses);
        $remaining = $durationSeconds - $consumed;
        $elapsedPct = $durationSeconds > 0 ? ($consumed / $durationSeconds) * 100 : 100.0;
        $overdue = $remaining < 0;

        $status = StepStatus::fromState($elapsedPct, $completed, $waiting, $warningPct);

        // Projected deadline from "now" for the remaining work (business
        // mode walks the calendar; calendar mode is a plain offset).
        $projected = null;
        if (! $completed && $remaining > 0) {
            $projected = $mode === DeadlineMode::Business
                ? $this->calculator->addBusinessSeconds($asOf, $remaining)
                : DateTimeImmutable::createFromInterface($asOf)
                    ->setTimezone($this->calculator->calendar()->timezone())
                    ->modify("+{$remaining} seconds");
        }

        return new DeadlineStatus(
            durationSeconds: $durationSeconds,
            consumedSeconds: $consumed,
            remainingSeconds: $remaining,
            elapsedPct: round($elapsedPct, 2),
            status: $status,
            overdue: $overdue,
            projectedDeadline: $projected,
        );
    }

    /** Seconds between two instants in the chosen mode. */
    private function span(DateTimeInterface $from, DateTimeInterface $to, DeadlineMode $mode): int
    {
        if ($mode === DeadlineMode::Business) {
            return $this->calculator->businessSecondsBetween($from, $to);
        }

        return max(0, $to->getTimestamp() - $from->getTimestamp());
    }
}

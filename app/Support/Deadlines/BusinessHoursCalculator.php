<?php

declare(strict_types=1);

namespace App\Support\Deadlines;

use DateTimeImmutable;
use DateTimeInterface;
use RuntimeException;

/**
 * The deadline engine's core arithmetic over a BusinessCalendar.
 *
 * Pure (no framework). Everything is expressed in seconds so callers
 * can work in any unit. Accepts any DateTimeInterface (so Laravel's
 * Carbon instances work unchanged) and returns DateTimeImmutable.
 *
 * Mexico City has not observed DST since 2023, so wall-clock arithmetic
 * is stable; the timezone is still honoured throughout for correctness.
 */
final class BusinessHoursCalculator
{
    /** Safety bound: give up after this many day-advances (≈3 years). */
    private const MAX_DAY_SCANS = 1100;

    public function __construct(private readonly BusinessCalendar $calendar)
    {
    }

    public function calendar(): BusinessCalendar
    {
        return $this->calendar;
    }

    /** Is the office open at this instant? */
    public function isOpen(DateTimeInterface $at): bool
    {
        $at = $this->calendar->toTz($at);
        foreach ($this->calendar->periodsFor($at) as [$open, $close]) {
            if ($at >= $open && $at < $close) {
                return true;
            }
        }

        return false;
    }

    /** The next instant (>= $from) at which the office is open. */
    public function nextOpen(DateTimeInterface $from): DateTimeImmutable
    {
        $cursor = $this->calendar->toTz($from);

        for ($i = 0; $i < self::MAX_DAY_SCANS; $i++) {
            foreach ($this->calendar->periodsFor($cursor) as [$open, $close]) {
                if ($cursor < $close) {
                    return $cursor < $open ? $open : $cursor;
                }
            }
            $cursor = $this->calendar->startOfNextDay($cursor);
        }

        throw new RuntimeException('No working period found within scan horizon.');
    }

    /**
     * Add $seconds of WORKING time to $start, skipping closed hours,
     * weekends and holidays. This is the primitive behind deadline
     * calculation and the spec §5.6 spillover example.
     */
    public function addBusinessSeconds(DateTimeInterface $start, int $seconds): DateTimeImmutable
    {
        if ($seconds < 0) {
            throw new RuntimeException('Cannot add negative business seconds.');
        }

        $cursor = $this->calendar->toTz($start);
        if ($seconds === 0) {
            return $this->nextOpen($cursor);
        }

        $remaining = $seconds;

        for ($i = 0; $i < self::MAX_DAY_SCANS; $i++) {
            foreach ($this->calendar->periodsFor($cursor) as [$open, $close]) {
                if ($cursor >= $close) {
                    continue; // period already behind us
                }
                $windowStart = $cursor < $open ? $open : $cursor;
                $available = $close->getTimestamp() - $windowStart->getTimestamp();
                if ($available <= 0) {
                    continue;
                }
                if ($available >= $remaining) {
                    return $windowStart->modify("+{$remaining} seconds");
                }
                $remaining -= $available;
                $cursor = $close;
            }
            $cursor = $this->calendar->startOfNextDay($cursor);
        }

        throw new RuntimeException('Deadline exceeded scan horizon — check calendar configuration.');
    }

    /**
     * Count WORKING seconds in the interval [$from, $to].
     * Returns 0 if $to <= $from.
     */
    public function businessSecondsBetween(DateTimeInterface $from, DateTimeInterface $to): int
    {
        $from = $this->calendar->toTz($from);
        $to = $this->calendar->toTz($to);
        if ($to <= $from) {
            return 0;
        }

        $total = 0;
        $cursor = $from;

        for ($i = 0; $i < self::MAX_DAY_SCANS; $i++) {
            if ($cursor >= $to) {
                break;
            }
            foreach ($this->calendar->periodsFor($cursor) as [$open, $close]) {
                // Clip the period to [from, to].
                $lo = $cursor > $open ? $cursor : $open;
                $hi = $to < $close ? $to : $close;
                if ($hi > $lo) {
                    $total += $hi->getTimestamp() - $lo->getTimestamp();
                }
            }
            $cursor = $this->calendar->startOfNextDay($cursor);
        }

        return $total;
    }
}

<?php

declare(strict_types=1);

namespace App\Support\Deadlines;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * Immutable description of a working calendar: which weekdays are
 * worked, the working periods within each day (supporting multiple
 * periods / lunch breaks), and the holidays.
 *
 * Pure value object — NO framework dependencies — so the deadline math
 * is fully unit-testable in isolation (roadmap Phase 2). Built from the
 * work_calendars / working_hours / holidays tables by
 * App\Services\BusinessCalendarFactory.
 *
 * Weekdays use ISO-8601 numbering: 1 = Monday … 7 = Sunday.
 */
final class BusinessCalendar
{
    /**
     * @param  array<int, array<int, array{0:int,1:int}>>  $weekdayPeriods
     *         weekday(1-7) => list of [openSecondsFromMidnight, closeSecondsFromMidnight],
     *         each period sorted ascending and non-overlapping.
     * @param  array<string, true>  $holidays  set of 'Y-m-d' dates
     */
    public function __construct(
        private readonly array $weekdayPeriods,
        private readonly array $holidays,
        private readonly DateTimeZone $tz,
    ) {
    }

    public function timezone(): DateTimeZone
    {
        return $this->tz;
    }

    /** Normalize any instant into this calendar's timezone. */
    public function toTz(DateTimeInterface $d): DateTimeImmutable
    {
        return DateTimeImmutable::createFromInterface($d)->setTimezone($this->tz);
    }

    public function isHoliday(DateTimeInterface $d): bool
    {
        return isset($this->holidays[$this->toTz($d)->format('Y-m-d')]);
    }

    public function isWorkingDay(DateTimeInterface $d): bool
    {
        $local = $this->toTz($d);
        $weekday = (int) $local->format('N');

        return ! $this->isHoliday($local) && ! empty($this->weekdayPeriods[$weekday] ?? []);
    }

    /**
     * Concrete working periods for the calendar date of $d, as
     * [open, close] DateTimeImmutable pairs in this timezone. Empty on
     * weekends / holidays / unconfigured days.
     *
     * @return array<int, array{0:DateTimeImmutable,1:DateTimeImmutable}>
     */
    public function periodsFor(DateTimeInterface $d): array
    {
        $local = $this->toTz($d);
        if ($this->isHoliday($local)) {
            return [];
        }

        $weekday = (int) $local->format('N');
        $midnight = $local->setTime(0, 0, 0);
        $out = [];

        foreach ($this->weekdayPeriods[$weekday] ?? [] as [$openSec, $closeSec]) {
            $out[] = [
                $midnight->modify("+{$openSec} seconds"),
                $midnight->modify("+{$closeSec} seconds"),
            ];
        }

        return $out;
    }

    /** Start of the next calendar day (00:00:00) after $d, in this tz. */
    public function startOfNextDay(DateTimeInterface $d): DateTimeImmutable
    {
        return $this->toTz($d)->setTime(0, 0, 0)->modify('+1 day');
    }
}

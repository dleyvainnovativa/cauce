<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Holiday;
use App\Models\WorkCalendar;
use App\Support\Deadlines\BusinessCalendar;
use App\Support\Deadlines\BusinessHoursCalculator;
use DateTimeZone;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * Builds the pure BusinessCalendar / calculator from persisted
 * work_calendars + working_hours + holidays (spec §5.6).
 *
 * IMPORTANT: we cache the *primitive data* (plain arrays + a timezone
 * string), never the BusinessCalendar object. Serializing an object with
 * private properties produces NUL-byte-mangled keys that the database
 * cache store corrupts, which previously came back as
 * __PHP_Incomplete_Class. Arrays serialize cleanly, so the calendar is
 * rebuilt from them each time (and memoized per request).
 */
class BusinessCalendarFactory
{
    private const CACHE_TTL = 3600;

    /** Per-request memo of built calculators, keyed by calendar id. */
    private array $memo = [];

    public function for(?int $departmentId = null): BusinessHoursCalculator
    {
        $calendar = $this->resolveModel($departmentId);

        if (isset($this->memo[$calendar->id])) {
            return $this->memo[$calendar->id];
        }

        $key = "business-calendar:{$calendar->id}";
        $data = Cache::get($key);

        // Defend against a stale entry from an older version (which cached
        // the object, not arrays) — rebuild if the shape is unexpected.
        if (! is_array($data) || ! isset($data['weekdayPeriods'], $data['holidays'], $data['timezone'])) {
            $data = $this->primitiveData($calendar);
            Cache::put($key, $data, self::CACHE_TTL);
        }

        $vo = new BusinessCalendar(
            $data['weekdayPeriods'],
            $data['holidays'],
            new DateTimeZone($data['timezone']),
        );

        return $this->memo[$calendar->id] = new BusinessHoursCalculator($vo);
    }

    public function serviceFor(?int $departmentId = null): DeadlineCalculationService
    {
        return new DeadlineCalculationService($this->for($departmentId));
    }

    public function forget(int $calendarId): void
    {
        unset($this->memo[$calendarId]);
        Cache::forget("business-calendar:{$calendarId}");
    }

    private function resolveModel(?int $departmentId): WorkCalendar
    {
        if ($departmentId !== null) {
            $dept = WorkCalendar::where('department_id', $departmentId)->where('active', true)->first();
            if ($dept) {
                return $dept;
            }
        }

        return WorkCalendar::default()
            ?? throw new RuntimeException('No default work calendar configured. Run the CalendarSeeder.');
    }

    /** @return array{weekdayPeriods: array, holidays: array, timezone: string} */
    private function primitiveData(WorkCalendar $calendar): array
    {
        $calendar->loadMissing('workingHours');

        $weekdayPeriods = [];
        foreach ($calendar->workingHours as $wh) {
            $weekdayPeriods[(int) $wh->weekday][] = [
                $this->toSeconds((string) $wh->open_time),
                $this->toSeconds((string) $wh->close_time),
            ];
        }
        foreach ($weekdayPeriods as &$periods) {
            usort($periods, fn ($a, $b) => $a[0] <=> $b[0]);
        }
        unset($periods);

        $holidays = [];
        $rows = Holiday::query()
            ->where(fn ($q) => $q->whereNull('work_calendar_id')->orWhere('work_calendar_id', $calendar->id))
            ->get(['date']);
        foreach ($rows as $h) {
            $holidays[$h->date->format('Y-m-d')] = true;
        }

        return [
            'weekdayPeriods' => $weekdayPeriods,
            'holidays' => $holidays,
            'timezone' => $calendar->timezone,
        ];
    }

    private function toSeconds(string $time): int
    {
        [$h, $m, $s] = array_pad(explode(':', $time), 3, '0');

        return ((int) $h) * 3600 + ((int) $m) * 60 + (int) $s;
    }
}

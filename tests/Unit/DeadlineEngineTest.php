<?php

declare(strict_types=1);

use App\Enums\DeadlineMode;
use App\Enums\StepStatus;
use App\Services\DeadlineCalculationService;
use App\Support\Deadlines\BusinessCalendar;
use App\Support\Deadlines\BusinessHoursCalculator;

/**
 * The deadline engine is pure, so these are fast unit tests with no
 * database. Calendar: Mon–Fri, 09:00–14:00 and 15:00–18:00 (1h lunch),
 * America/Mexico_City.
 */

const HOUR = 3600;

function tz(): DateTimeZone
{
    return new DateTimeZone('America/Mexico_City');
}

function workWeek(): array
{
    $day = [[9 * HOUR, 14 * HOUR], [15 * HOUR, 18 * HOUR]];

    return [1 => $day, 2 => $day, 3 => $day, 4 => $day, 5 => $day]; // Mon..Fri
}

function calc(array $holidays = []): BusinessHoursCalculator
{
    return new BusinessHoursCalculator(new BusinessCalendar(workWeek(), $holidays, tz()));
}

function at(string $s): DateTimeImmutable
{
    return new DateTimeImmutable($s, tz());
}

function f(DateTimeImmutable $d): string
{
    return $d->format('Y-m-d H:i:s');
}

describe('addBusinessSeconds', function () {
    it('spills past closing into the next working day (spec §5.6)', function () {
        // Tue 17:00 + 4h: 1h left today, 3h next morning -> Wed 12:00.
        expect(f(calc()->addBusinessSeconds(at('2026-12-29 17:00:00'), 4 * HOUR)))
            ->toBe('2026-12-30 12:00:00');
    });

    it('stays within a single period', function () {
        expect(f(calc()->addBusinessSeconds(at('2026-12-30 09:00:00'), 2 * HOUR)))
            ->toBe('2026-12-30 11:00:00');
    });

    it('skips the lunch break', function () {
        // Wed 13:00 + 2h: 1h to lunch, 1h after -> 16:00.
        expect(f(calc()->addBusinessSeconds(at('2026-12-30 13:00:00'), 2 * HOUR)))
            ->toBe('2026-12-30 16:00:00');
    });

    it('jumps forward when starting before opening', function () {
        expect(f(calc()->addBusinessSeconds(at('2026-12-30 07:00:00'), 1 * HOUR)))
            ->toBe('2026-12-30 10:00:00');
    });

    it('skips weekends', function () {
        // Fri 17:00 + 2h -> Mon 10:00.
        expect(f(calc()->addBusinessSeconds(at('2026-01-09 17:00:00'), 2 * HOUR)))
            ->toBe('2026-01-12 10:00:00');
    });

    it('skips holidays', function () {
        // Wed 2026-12-30 is a holiday -> spillover lands Thu.
        expect(f(calc(['2026-12-30' => true])->addBusinessSeconds(at('2026-12-29 17:00:00'), 4 * HOUR)))
            ->toBe('2026-12-31 12:00:00');
    });
});

describe('businessSecondsBetween', function () {
    it('counts a full working day as 8h', function () {
        expect(calc()->businessSecondsBetween(at('2026-12-30 09:00:00'), at('2026-12-30 18:00:00')))
            ->toBe(8 * HOUR);
    });

    it('excludes the lunch gap', function () {
        expect(calc()->businessSecondsBetween(at('2026-12-30 13:00:00'), at('2026-12-30 16:00:00')))
            ->toBe(2 * HOUR);
    });

    it('counts only open time across a weekend', function () {
        expect(calc()->businessSecondsBetween(at('2026-01-09 17:00:00'), at('2026-01-12 10:00:00')))
            ->toBe(2 * HOUR);
    });
});

describe('isOpen / nextOpen', function () {
    it('is closed during lunch and opens at 15:00', function () {
        expect(calc()->isOpen(at('2026-12-30 14:30:00')))->toBeFalse();
        expect(f(calc()->nextOpen(at('2026-12-30 14:30:00'))))->toBe('2026-12-30 15:00:00');
    });

    it('rolls a Saturday forward to Monday opening', function () {
        expect(f(calc()->nextOpen(at('2026-01-10 12:00:00'))))->toBe('2026-01-12 09:00:00');
    });
});

describe('DeadlineCalculationService', function () {
    beforeEach(function () {
        $this->svc = new DeadlineCalculationService(calc());
        $this->start = at('2026-12-30 09:00:00');
        $this->dur = 4 * HOUR;
    });

    it('computes calendar-mode deadlines as a plain offset', function () {
        expect(f($this->svc->deadline(at('2026-12-29 17:00:00'), 4 * HOUR, DeadlineMode::Calendar)))
            ->toBe('2026-12-29 21:00:00');
    });

    it('subtracts authorized pauses from consumed time', function () {
        $pauses = [[at('2026-12-30 10:00:00'), at('2026-12-30 11:00:00')]];
        expect($this->svc->consumedSeconds($this->start, at('2026-12-30 13:00:00'), DeadlineMode::Business, $pauses))
            ->toBe(3 * HOUR); // 4h elapsed − 1h paused
    });

    it('resolves the traffic light from elapsed %', function () {
        expect($this->svc->evaluate($this->start, $this->dur, DeadlineMode::Business, at('2026-12-30 11:00:00'))->status)
            ->toBe(StepStatus::Green)                                   // 50%
            ->and($this->svc->evaluate($this->start, $this->dur, DeadlineMode::Business, at('2026-12-30 12:00:00'))->status)
            ->toBe(StepStatus::Amber)                                   // 75%
            ->and($this->svc->evaluate($this->start, $this->dur, DeadlineMode::Business, at('2026-12-30 17:00:00'))->status)
            ->toBe(StepStatus::Red);                                    // overdue
    });

    it('lets completed and waiting states override the deadline color', function () {
        expect($this->svc->evaluate($this->start, $this->dur, DeadlineMode::Business, at('2026-12-30 17:00:00'), [], true)->status)
            ->toBe(StepStatus::Blue)
            ->and($this->svc->evaluate($this->start, $this->dur, DeadlineMode::Business, at('2026-12-30 11:00:00'), [], false, true)->status)
            ->toBe(StepStatus::Gray);
    });

    it('projects the remaining deadline from now', function () {
        // 2h consumed by 11:00, 2h left, stays inside the morning block -> 13:00.
        $status = $this->svc->evaluate($this->start, $this->dur, DeadlineMode::Business, at('2026-12-30 11:00:00'));
        expect(f($status->projectedDeadline))->toBe('2026-12-30 13:00:00')
            ->and($status->overdue)->toBeFalse();
    });
});

<?php

declare(strict_types=1);

use App\Modules\Stores\Domain\OpeningHours\ClosedDays;
use App\Modules\Stores\Domain\OpeningHours\DayHours;
use App\Modules\Stores\Domain\OpeningHours\OpeningCalendar;
use App\Modules\Stores\Domain\OpeningHours\OpeningState;
use App\Modules\Stores\Domain\OpeningHours\WeeklyHours;
use Carbon\CarbonImmutable;

/*
 * KAN-288: open now and next opening, in Indian time. 21 Dec 2026 is a Monday.
 */

/** State at an Indian time. The moment is passed in UTC, as the server has it. */
function openingAt(OpeningCalendar $calendar, string $indianTime): OpeningState
{
    return $calendar->at(CarbonImmutable::parse($indianTime, 'Asia/Kolkata')->utc());
}

function hours(string $from, string $to): DayHours
{
    return new DayHours(DayHours::minutes($from), DayHours::minutes($to) ?: DayHours::DAY);
}

it('is open from the opening minute until just before closing time', function (): void {
    $calendar = new OpeningCalendar(WeeklyHours::everyDay(hours('06:00', '23:00')));

    expect(openingAt($calendar, '2026-12-21 05:59:59'))->open->toBeFalse()
        ->and(openingAt($calendar, '2026-12-21 05:59:59')->opensAt?->format('c'))->toBe('2026-12-21T06:00:00+05:30')
        ->and(openingAt($calendar, '2026-12-21 06:00:00'))->open->toBeTrue()
        ->and(openingAt($calendar, '2026-12-21 22:59:59')->closesAt?->format('c'))->toBe('2026-12-21T23:00:00+05:30')
        ->and(openingAt($calendar, '2026-12-21 23:00:00'))->open->toBeFalse()
        ->and(openingAt($calendar, '2026-12-21 23:00:00')->opensAt?->format('c'))->toBe('2026-12-22T06:00:00+05:30');
});

it('uses the Indian weekday, also when UTC is still on the day before', function (): void {
    // Tuesday 02:00 in India is Monday 20:30 UTC.
    $tuesdayOnly = new OpeningCalendar(new WeeklyHours([2 => DayHours::allDay()]));

    expect(openingAt($tuesdayOnly, '2026-12-22 02:00'))->open->toBeTrue()
        ->and(openingAt($tuesdayOnly, '2026-12-22 02:00')->closesAt?->format('c'))->toBe('2026-12-23T00:00:00+05:30')
        ->and(openingAt($tuesdayOnly, '2026-12-23 00:00')->opensAt?->format('c'))->toBe('2026-12-29T00:00:00+05:30');
});

it('runs through midnight when the next day opens at 00:00', function (): void {
    $lateMonday = new OpeningCalendar(new WeeklyHours([1 => hours('18:00', '00:00'), 2 => hours('00:00', '02:00')]));
    $always = new OpeningCalendar(WeeklyHours::everyDay(DayHours::allDay()));

    expect(openingAt($lateMonday, '2026-12-21 23:30')->closesAt?->format('c'))->toBe('2026-12-22T02:00:00+05:30')
        ->and(openingAt($always, '2026-12-21 23:30'))->open->toBeTrue()->closesAt->toBeNull();
});

it('is closed on every day of a closure and names it', function (): void {
    $calendar = new OpeningCalendar(WeeklyHours::everyDay(hours('06:00', '00:00')), [
        new ClosedDays('Stock audit', '2027-03-30', '2027-03-31'),
        new ClosedDays('Repair work', '2027-04-01', '2027-04-01'),
    ]);

    $first = openingAt($calendar, '2027-03-30 12:00');
    expect($first)->open->toBeFalse()->closureName->toBe('Stock audit')
        ->and($first->opensAt?->format('c'))->toBe('2027-04-02T06:00:00+05:30')
        ->and(openingAt($calendar, '2027-04-01 23:59'))->closureName->toBe('Repair work')
        ->and(openingAt($calendar, '2027-04-02 06:00'))->open->toBeTrue()->closureName->toBeNull()
        // The night before: closed because of the hour, not the holiday.
        ->and(openingAt($calendar, '2027-03-30 00:00')->closureName)->toBe('Stock audit')
        ->and(openingAt($calendar, '2027-03-29 23:59')->closesAt?->format('c'))->toBe('2027-03-30T00:00:00+05:30');
});

it('skips closed weekdays and closures together when it looks for the next opening', function (): void {
    $weekdays = new OpeningCalendar(
        new WeeklyHours(array_fill(1, 5, hours('08:00', '17:00'))),
        [new ClosedDays('New stock', '2026-12-28', '2026-12-29')],
    );

    // Friday evening: weekend, then Monday and Tuesday closed.
    expect(openingAt($weekdays, '2026-12-25 17:00')->opensAt?->format('c'))->toBe('2026-12-30T08:00:00+05:30');
});

it('needs at least one open day and survives the trip to JSON', function (): void {
    $week = new WeeklyHours([1 => hours('06:00', '00:00'), 5 => DayHours::allDay()]);

    expect($week->toJson())->toBe('{"1":[360,1440],"2":null,"3":null,"4":null,"5":[0,1440],"6":null,"7":null}')
        ->and(WeeklyHours::fromJson($week->toJson()))->toEqual($week)
        ->and(fn () => new WeeklyHours([]))->toThrow(InvalidArgumentException::class);
});

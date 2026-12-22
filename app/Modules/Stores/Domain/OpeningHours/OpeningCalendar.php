<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\OpeningHours;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Weekly hours + holiday closures of one store => open now, and what comes next. Works in Indian time,
 * whatever the server clock uses. The closing minute itself is closed: 06:00 to 23:00 ends at 22:59:59.
 */
final readonly class OpeningCalendar
{
    public const TIMEZONE = 'Asia/Kolkata';

    /** Closures reach a year ahead and last up to 30 days; after them comes an open day within a week. */
    private const LOOK_AHEAD_DAYS = 410;

    /** @param  list<ClosedDays>  $closures current and planned ones */
    public function __construct(
        private WeeklyHours $week,
        private array $closures = [],
    ) {}

    public static function today(): string
    {
        return CarbonImmutable::now(self::TIMEZONE)->toDateString();
    }

    public function at(DateTimeInterface $moment): OpeningState
    {
        $now = CarbonImmutable::instance($moment)->setTimezone(self::TIMEZONE);
        $today = $now->startOfDay();
        $hours = $this->hoursOn($today);

        if ($hours !== null && $now >= self::time($today, $hours->opens) && $now < self::time($today, $hours->closes)) {
            return new OpeningState(true, closesAt: $this->closingTime($today));
        }

        return new OpeningState(false, opensAt: $this->nextOpening($now), closureName: $this->closureOn($today)?->name);
    }

    private function hoursOn(CarbonImmutable $day): ?DayHours
    {
        return $this->closureOn($day) === null ? $this->week->on($day->dayOfWeekIso) : null;
    }

    private function closureOn(CarbonImmutable $day): ?ClosedDays
    {
        $date = $day->toDateString();

        return array_find($this->closures, fn (ClosedDays $closure): bool => $closure->covers($date));
    }

    /** Follows days that join at midnight (24 hours, or until 00:00 and open again from 00:00). */
    private function closingTime(CarbonImmutable $day): ?CarbonImmutable
    {
        for ($i = 0; $i <= 7; $i++, $day = $day->addDay()) {
            $hours = $this->hoursOn($day);
            $next = $this->hoursOn($day->addDay());

            if ($hours !== null && ($hours->closes < DayHours::DAY || $next === null || $next->opens > 0)) {
                return self::time($day, $hours->closes);
            }
        }

        return null;
    }

    private function nextOpening(CarbonImmutable $now): ?CarbonImmutable
    {
        $day = $now->startOfDay();

        for ($i = 0; $i <= self::LOOK_AHEAD_DAYS; $i++, $day = $day->addDay()) {
            $hours = $this->hoursOn($day);

            if ($hours !== null && self::time($day, $hours->opens) > $now) {
                return self::time($day, $hours->opens);
            }
        }

        return null;
    }

    private static function time(CarbonImmutable $day, int $minutes): CarbonImmutable
    {
        return $day->addMinutes($minutes);
    }
}

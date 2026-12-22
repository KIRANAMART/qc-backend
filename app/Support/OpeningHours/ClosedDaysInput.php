<?php

declare(strict_types=1);

namespace App\Support\OpeningHours;

use Carbon\CarbonImmutable;

/** Limits of a holiday closure (STR-W3), the same for our stores and vendor locations. Days are Y-m-d, Indian days. */
final class ClosedDaysInput
{
    public const MAX_DAYS_AHEAD = 365;

    public const MAX_DAYS_LONG = 30;

    /** Running and planned ones of one shop. */
    public const MAX_PLANNED = 50;

    /** The last day a closure may have. */
    public static function lastDay(): string
    {
        return CarbonImmutable::parse(OpeningCalendar::today())->addDays(self::MAX_DAYS_AHEAD)->toDateString();
    }

    /** What is wrong with the last day, both days being valid dates. */
    public static function lengthProblem(string $startsOn, string $endsOn): ?string
    {
        $days = 1 + (int) CarbonImmutable::parse($startsOn)->diffInDays(CarbonImmutable::parse($endsOn));

        return match (true) {
            $days < 1 => 'The last day must be the first day or later.',
            $days > self::MAX_DAYS_LONG => 'A closure can be at most '.self::MAX_DAYS_LONG.' days long.',
            default => null,
        };
    }

    /**
     * @param  string  $prefix  "closures.*." for a list
     * @return array<string, string>
     */
    public static function messages(string $prefix = ''): array
    {
        $day = 'Pick a day from today up to '.self::MAX_DAYS_AHEAD.' days ahead.';

        return ["{$prefix}name.*" => 'Enter 2 to 40 letters.', "{$prefix}starts_on.*" => $day, "{$prefix}ends_on.*" => $day];
    }
}

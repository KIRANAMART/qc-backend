<?php

declare(strict_types=1);

namespace App\Support\OpeningHours;

use Illuminate\Validation\Validator;

/**
 * The seven days of an opening hours form (STR-W3), the same for our stores and vendor locations: each day has a
 * weekday, a mode and two times. The requests list the field rules, so they show up in the API docs.
 */
final class WeeklyHoursInput
{
    public const QUARTER_HOUR = 'regex:/\A([01]\d|2[0-3]):(00|15|30|45)\z/';

    /** Rules between fields. Call it after the field rules; does nothing when the days already have errors. */
    public static function check(Validator $validator, string $field, mixed $days): void
    {
        if (! is_array($days) || $validator->errors()->hasAny([$field, "{$field}.*"])) {
            return;
        }

        /** @var list<array{mode: string, opens_at?: string|null, closes_at?: string|null}> $days */
        foreach ($days as $i => $day) {
            if ($day['mode'] === DayMode::Hours->value) {
                $hours = self::hours($day);
                if ($hours->closes <= $hours->opens) {
                    $validator->errors()->add("{$field}.{$i}.closes_at", 'Closing time must be after opening time. For the whole night use 24 h.');
                }
            }
        }

        if (array_all($days, fn (array $day): bool => $day['mode'] === DayMode::Closed->value)) {
            $validator->errors()->add($field, 'At least one day must be open.');
        }
    }

    /** @return array<string, string> */
    public static function messages(string $field): array
    {
        return [
            "{$field}.*.weekday.*" => 'Send every weekday once, 1 (Monday) to 7 (Sunday).',
            "{$field}.*.mode.*" => 'Pick hours, 24 h or closed.',
            "{$field}.*.opens_at.required_if" => 'Pick an opening time.',
            "{$field}.*.opens_at.*" => 'Pick a time in steps of 15 minutes.',
            "{$field}.*.closes_at.required_if" => 'Pick a closing time.',
            "{$field}.*.closes_at.*" => 'Pick a time in steps of 15 minutes.',
            "{$field}.*" => 'Send all seven days.',
        ];
    }

    /** @param  list<array{weekday: int|string, mode: string, opens_at?: string|null, closes_at?: string|null}>  $days  checked days */
    public static function toWeek(array $days): WeeklyHours
    {
        $week = [];
        foreach ($days as $day) {
            $week[(int) $day['weekday']] = match (DayMode::from($day['mode'])) {
                DayMode::Closed => null,
                DayMode::AllDay => DayHours::allDay(),
                DayMode::Hours => self::hours($day),
            };
        }

        return new WeeklyHours($week);
    }

    /** @param  array{opens_at?: string|null, closes_at?: string|null, ...}  $day */
    private static function hours(array $day): DayHours
    {
        return new DayHours(
            DayHours::minutes((string) ($day['opens_at'] ?? '')),
            // 00:00 = midnight at the end of the day.
            DayHours::minutes((string) ($day['closes_at'] ?? '')) ?: DayHours::DAY,
        );
    }
}

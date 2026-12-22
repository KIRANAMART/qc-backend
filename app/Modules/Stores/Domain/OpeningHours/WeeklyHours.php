<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\OpeningHours;

use InvalidArgumentException;

/** Opening hours for Monday (1) to Sunday (7); null = closed that day. */
final readonly class WeeklyHours
{
    /** @var array<int, DayHours|null> ISO weekday 1 to 7, in order */
    public array $days;

    /** @param  array<int, DayHours|null>  $days a missing day is closed */
    public function __construct(array $days)
    {
        $week = [];
        for ($weekday = 1; $weekday <= 7; $weekday++) {
            $week[$weekday] = $days[$weekday] ?? null;
        }

        if (array_filter($week) === []) {
            throw new InvalidArgumentException('At least one day must be open.');
        }

        $this->days = $week;
    }

    public static function everyDay(DayHours $hours): self
    {
        return new self(array_fill(1, 7, $hours));
    }

    public function on(int $weekday): ?DayHours
    {
        return $this->days[$weekday];
    }

    public function toJson(): string
    {
        return json_encode(array_map(
            fn (?DayHours $day): ?array => $day === null ? null : [$day->opens, $day->closes], $this->days), JSON_THROW_ON_ERROR);
    }

    public static function fromJson(string $json): self
    {
        /** @var array<int, array{0: int, 1: int}|null> $days */
        $days = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        return new self(array_map(fn (?array $day): ?DayHours => $day === null ? null : new DayHours($day[0], $day[1]), $days));
    }
}

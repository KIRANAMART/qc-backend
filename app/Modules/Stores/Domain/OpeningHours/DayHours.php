<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\OpeningHours;

/** Opening period of one day, in minutes from 00:00 Indian time. 1440 = midnight at the end of the day. */
final readonly class DayHours
{
    public const DAY = 1440;

    public function __construct(
        public int $opens,
        public int $closes,
    ) {}

    public static function allDay(): self
    {
        return new self(0, self::DAY);
    }

    public function isAllDay(): bool
    {
        return $this->opens === 0 && $this->closes === self::DAY;
    }

    /** "06:00" => 360 */
    public static function minutes(string $time): int
    {
        [$hours, $minutes] = explode(':', $time);

        return (int) $hours * 60 + (int) $minutes;
    }

    /** 360 => "06:00", 1440 => "00:00" */
    public static function time(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60) % 24, $minutes % 60);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Support\OpeningHours\DayHours;
use App\Support\OpeningHours\DayMode;
use App\Support\OpeningHours\WeeklyHours;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Opening hours of one weekday, the same shape as the form sends. */
final class DayHoursResource extends JsonResource
{
    public function __construct(private readonly int $weekday, private readonly ?DayHours $hours)
    {
        // Not $hours: a resource around null becomes null, and a closed day would be gone.
        parent::__construct($weekday);
    }

    /** @return list<self> Monday to Sunday */
    public static function week(WeeklyHours $week): array
    {
        $days = [];
        foreach ($week->days as $weekday => $hours) {
            $days[] = new self($weekday, $hours);
        }

        return $days;
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $hours = $this->hours;
        $mode = match (true) {
            $hours === null => DayMode::Closed,
            $hours->isAllDay() => DayMode::AllDay,
            default => DayMode::Hours,
        };
        $timed = $mode === DayMode::Hours ? $hours : null;

        return [
            /** @var int 1 = Monday to 7 = Sunday. */
            'weekday' => $this->weekday,
            'mode' => $mode,
            /** @var string|null "06:00", only for mode hours. */
            'opens_at' => $timed === null ? null : DayHours::time($timed->opens),
            /** @var string|null "00:00" = midnight at the end of the day. Only for mode hours. */
            'closes_at' => $timed === null ? null : DayHours::time($timed->closes),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Resources;

use App\Http\Resources\DayHoursResource;
use App\Modules\Stores\Application\Timings\TimingsView;
use App\Modules\Stores\Domain\Enums\StoreStatus;
use App\Support\OpeningHours\WeeklyHours;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Stores > a store > Timings.
 *
 * @property TimingsView $resource
 */
final class TimingsResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $store = $this->resource->store;
        $timings = $this->resource->timings;
        $now = $this->resource->now;

        return [
            'store' => [
                'id' => $store->id,
                'code' => $store->code,
                'name' => $store->name,
                'status' => $store->status,
            ],
            /** Null until the first save. */
            'hours' => $timings === null ? null : [
                /** @var list<DayHoursResource> Monday to Sunday. */
                'days' => self::days($timings->week),
                'updated_by' => $timings->updated_by_name,
                'updated_at' => $timings->updated_at->toIso8601String(),
                /** @var int Send it back when you save the hours. */
                'version' => $timings->version,
            ],
            /** Running and planned closures, soonest first. Past ones are in the audit log. */
            'closures' => StoreClosureResource::collection($this->resource->closures),
            /** What the hours and closures mean at this moment. Null without hours. */
            'now' => $now === null ? null : [
                /** @var bool Inside the hours and no closure today. Says nothing about the open / close switch. */
                'within_hours' => $now->open,
                /** @var bool Within the hours and switched on. */
                'taking_orders' => $now->open && $store->status === StoreStatus::Open,
                /** @var string|null When the hours end, only within the hours. Null when it is 24 hours every day. */
                'closes_at' => $now->closesAt?->toIso8601String(),
                /** @var string|null When the hours start again, only outside the hours. */
                'opens_at' => $now->opensAt?->toIso8601String(),
                /** @var string|null Name of the closure that runs today. */
                'closure_name' => $now->closureName,
            ],
        ];
    }

    /** @return list<DayHoursResource> */
    private static function days(WeeklyHours $week): array
    {
        $days = [];
        foreach ($week->days as $weekday => $hours) {
            $days[] = new DayHoursResource($weekday, $hours);
        }

        return $days;
    }
}

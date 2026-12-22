<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Http\Resources\DayHoursResource;
use App\Modules\Partners\Domain\Enums\VendorLocationStatus;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Partners\Domain\Models\VendorLocationClosure;
use App\Support\OpeningHours\WeeklyHours;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A location of a vendor with its delivery area: a circle around the pin.
 *
 * @property VendorLocation $resource
 */
final class VendorLocationResource extends JsonResource
{
    public function __construct(VendorLocation $location, private readonly bool $takesOrders)
    {
        parent::__construct($location);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $location = $this->resource;
        // A vendor with stock in our dark stores has an address here, but no hours and no own area.
        $hours = $this->takesOrders ? $location->opening_hours : null;
        $now = $this->takesOrders ? $location->openingState() : null;

        return [
            'id' => $location->id,
            'name' => $location->name,
            'building_street' => $location->building_street,
            'area' => $location->area,
            'pincode' => $location->pincode,
            'landmark' => $location->landmark,
            'latitude' => $location->location->latitude,
            'longitude' => $location->location->longitude,
            /** @var VendorLocationStatus|null open = switched on by the vendor. Null for dark_store_stock. */
            'status' => $this->takesOrders ? $location->status() : null,
            /** @var float|null Kilometres around the pin, straight line. */
            'radius_km' => $this->takesOrders ? $location->radius_km : null,
            /** @var int|null What customers are promised. */
            'delivery_minutes' => $this->takesOrders ? $location->delivery_minutes : null,
            /** @var list<DayHoursResource>|null Monday to Sunday. */
            'hours' => $hours === null ? null : self::days($hours),
            /** @var list<array{name: string, starts_on: string, ends_on: string}> Running and planned closed days, soonest first. */
            'closures' => $this->takesOrders ? array_values($location->currentClosures->map(fn (VendorLocationClosure $closure): array => [
                'name' => $closure->name,
                'starts_on' => $closure->starts_on->toDateString(),
                'ends_on' => $closure->ends_on->toDateString(),
            ])->all()) : [],
            /** What the hours and closed days mean at this moment. Null without hours. */
            'now' => $now === null ? null : [
                /** @var bool Says nothing about the status: a closed location can be within its hours. */
                'within_hours' => $now->open,
                /** @var string|null When the hours start again, only outside the hours. */
                'opens_at' => $now->opensAt?->toIso8601String(),
                /** @var string|null Name of the closed day today. */
                'closure_name' => $now->closureName,
            ],
            'contact' => [
                'name' => $location->contact_name,
                /** @var string Always masked. */
                'phone' => Masked::phone($location->contact_phone),
            ],
            'created_by_name' => $location->created_by_name,
            'created_at' => $location->created_at->toIso8601String(),
            'updated_at' => $location->updated_at->toIso8601String(),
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

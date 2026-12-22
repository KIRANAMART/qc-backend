<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Http\Resources\DayHoursResource;
use App\Modules\Partners\Application\Locations\LocationView;
use App\Modules\Partners\Domain\Enums\VendorLocationStatus;
use App\Modules\Partners\Domain\Models\VendorLocationClosure;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A location as its vendor sees and edits it. Status, area, hours and closed days are null or empty for a vendor
 * with stock in our dark stores (delivery_mode dark_store_stock).
 *
 * @property LocationView $resource
 */
final class OwnLocationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $location = $this->resource->location;
        $takesOrders = $this->resource->takesOrders;
        $hours = $takesOrders ? $location->opening_hours : null;
        $now = $takesOrders ? $location->openingState() : null;

        return [
            'id' => $location->id,
            'name' => $location->name,
            'building_street' => $location->building_street,
            'area' => $location->area,
            'pincode' => $location->pincode,
            'landmark' => $location->landmark,
            'latitude' => $location->location->latitude,
            'longitude' => $location->location->longitude,
            'contact_name' => $location->contact_name,
            /** @var string +91XXXXXXXXXX */
            'contact_phone' => $location->contact_phone,
            /** @var VendorLocationStatus|null setup = hours or delivery area missing, closed = switched off, open = switched on. */
            'status' => $takesOrders ? $location->status() : null,
            /** Who used the switch last. Null when nobody did yet. */
            'switched' => ! $takesOrders || $location->switched_at === null ? null : [
                'at' => $location->switched_at->toIso8601String(),
                /** @var string|null Null when our staff changed how you deliver. */
                'by_name' => $location->switched_by_name,
                'by_me' => $this->resource->switchedByMe,
            ],
            /** @var float|null Kilometres around the pin, straight line. */
            'radius_km' => $takesOrders ? $location->radius_km : null,
            /** @var int|null What customers are promised. */
            'delivery_minutes' => $takesOrders ? $location->delivery_minutes : null,
            /** @var list<DayHoursResource>|null Monday to Sunday. */
            'hours' => $hours === null ? null : DayHoursResource::week($hours),
            /** @var list<array{name: string, starts_on: string, ends_on: string}> Running and planned closed days, soonest first. */
            'closures' => $takesOrders ? array_values($location->currentClosures->map(fn (VendorLocationClosure $closure): array => [
                'name' => $closure->name,
                'starts_on' => $closure->starts_on->toDateString(),
                'ends_on' => $closure->ends_on->toDateString(),
            ])->all()) : [],
            /** What the hours and closed days mean at this moment. Null without hours. */
            'now' => $now === null ? null : [
                /** @var bool Says nothing about the status: a closed location can be within its hours. */
                'within_hours' => $now->open,
                /** @var string|null When the hours end, only within the hours. Null when it is 24 hours every day. */
                'closes_at' => $now->closesAt?->toIso8601String(),
                /** @var string|null When the hours start again, only outside the hours. */
                'opens_at' => $now->opensAt?->toIso8601String(),
                /** @var string|null Name of the closed day today. */
                'closure_name' => $now->closureName,
            ],
            /** @var int Orders placed here and not finished. 0 until the Orders module exists. */
            'open_orders' => $this->resource->openOrders,
            /** @var int Send it back when you save the form. */
            'version' => $location->version,
            'created_at' => $location->created_at->toIso8601String(),
            'updated_at' => $location->updated_at->toIso8601String(),
        ];
    }
}

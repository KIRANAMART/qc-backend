<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Resources;

use App\Http\Resources\ServiceableVendorLocationResource;
use App\Modules\Stores\Contracts\Serviceability\Serviceability;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Do we deliver to this place now? All fields but vendor_locations are about our own stores.
 *
 * @property Serviceability $resource
 */
final class ServiceabilityResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $result = $this->resource;

        return [
            /** @var bool The customer can order from our own store to this place right now. */
            'serviceable' => $result->serviceable,
            /** Null when serviceable. outside: no own store delivers there. coming_soon: the city is not live yet. closed: a store delivers there, but not now. */
            'reason' => $result->reason,
            /** The store that delivers there, also while it is closed (browsing works). Null for outside and coming_soon. */
            'store' => $result->store === null ? null : [
                'id' => $result->store->id,
                'name' => $result->store->name,
                /** @var bool Takes orders right now. */
                'open_now' => $result->serviceable,
            ],
            /** The nearest city we know, within 50 km. */
            'city' => $result->city === null ? null : [
                'id' => $result->city->id,
                'name' => $result->city->name,
                /** @var string|null "2027-01", only for coming_soon and when the month is planned. */
                'expected_launch_month' => $result->city->expectedLaunchMonth,
            ],
            /** @var int|null Delivery time in minutes, only when serviceable. */
            'eta_minutes' => $result->etaMinutes,
            /** @var string|null Indian time, only for closed. Null when nobody knows yet (staff switched the store off). */
            'next_opening_at' => $result->nextOpeningAt?->format(DateTimeInterface::ATOM),
            /** @var string|null Holiday of today: "Closed for Diwali". Only for closed. */
            'closure_name' => $result->closureName,
            /** @var list<ServiceableVendorLocationResource> Vendors that deliver there, open now first, then the nearest. Also filled when no own store does. */
            'vendor_locations' => ServiceableVendorLocationResource::list($result->vendorLocations),
        ];
    }
}

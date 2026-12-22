<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Resources;

use App\Http\Resources\ServiceableVendorLocationResource;
use App\Modules\Identity\Application\CustomerAddresses\AddressDelivery;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A saved address with the delivery answer of this moment.
 *
 * @property AddressDelivery $resource
 */
final class CustomerAddressResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $address = $this->resource->address;
        $delivery = $this->resource->delivery;

        return [
            'id' => $address->id,
            'label' => $address->label,
            /** Name of the address, only for label other. */
            'custom_label' => $address->custom_label,
            /** Flat, house or floor. */
            'house' => $address->house,
            'building_street' => $address->building_street,
            'landmark' => $address->landmark,
            'area' => $address->area,
            /** Null for a place outside towns. */
            'city' => $address->city,
            'pincode' => $address->pincode,
            /** @var float */
            'latitude' => $address->location->latitude,
            /** @var float */
            'longitude' => $address->location->longitude,
            'receiver_name' => $address->receiver_name,
            /** +91XXXXXXXXXX */
            'receiver_phone' => $address->receiver_phone,
            'is_default' => $address->is_default,
            /** @var string|null Last time it was chosen in the location picker or at checkout. */
            'last_used_at' => $address->last_used_at?->toIso8601ZuluString(),
            /** Checked now, same fields as stores/serviceability/check. Check again at checkout. */
            'delivery' => [
                /** @var bool The customer can order from our own store to this address right now. */
                'serviceable' => $delivery->serviceable,
                /** Null when serviceable. closed: a store delivers there, but not now. */
                'reason' => $delivery->reason,
                'store' => $delivery->store === null ? null : [
                    'id' => $delivery->store->id,
                    'name' => $delivery->store->name,
                    /** @var bool Takes orders right now. */
                    'open_now' => $delivery->serviceable,
                ],
                /** The nearest city we know, within 50 km. */
                'city' => $delivery->city === null ? null : [
                    'id' => $delivery->city->id,
                    'name' => $delivery->city->name,
                    /** @var string|null "2027-01", only for coming_soon and when the month is planned. */
                    'expected_launch_month' => $delivery->city->expectedLaunchMonth,
                ],
                /** @var int|null Delivery time in minutes, only when serviceable. */
                'eta_minutes' => $delivery->etaMinutes,
                /** @var string|null Indian time, only for closed. Null when nobody knows yet. */
                'next_opening_at' => $delivery->nextOpeningAt?->format(DateTimeInterface::ATOM),
                /** @var string|null Holiday of today, only for closed. */
                'closure_name' => $delivery->closureName,
                /** @var list<ServiceableVendorLocationResource> Vendors that deliver there, open now first, then the nearest. Also filled when no own store does. */
                'vendor_locations' => ServiceableVendorLocationResource::list($delivery->vendorLocations),
            ],
        ];
    }
}

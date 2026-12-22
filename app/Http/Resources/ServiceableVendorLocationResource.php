<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Modules\Stores\Contracts\Serviceability\ServiceableVendorLocation;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A vendor location that delivers to a place, for customers: in the serviceability check and in a saved address.
 *
 * @property ServiceableVendorLocation $resource
 */
final class ServiceableVendorLocationResource extends JsonResource
{
    /**
     * @param  list<ServiceableVendorLocation>  $locations
     * @return list<self>
     */
    public static function list(array $locations): array
    {
        return array_map(fn (ServiceableVendorLocation $location): self => new self($location), $locations);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $location = $this->resource;

        return [
            'id' => $location->id,
            /** @var string One vendor can have several locations in the list. */
            'vendor_id' => $location->vendorId,
            'shop_name' => $location->shopName,
            /** @var bool Takes orders right now. */
            'open_now' => $location->openNow,
            /** @var int The vendor's own promise, from order to door. */
            'eta_minutes' => $location->deliveryMinutes,
            /** @var string|null Indian time, only while it is not open now. */
            'next_opening_at' => $location->nextOpeningAt?->format(DateTimeInterface::ATOM),
            /** @var string|null Closed day of today: "Closed for Diwali". */
            'closure_name' => $location->closureName,
        ];
    }
}

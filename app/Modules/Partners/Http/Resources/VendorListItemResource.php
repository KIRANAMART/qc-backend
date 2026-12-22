<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Partners\Application\Vendors\VendorRow;
use App\Modules\Partners\Domain\Enums\VendorAttention;
use App\Modules\Partners\Domain\Enums\VendorStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of Partners > Vendors.
 *
 * @property VendorRow $resource
 */
final class VendorListItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $vendor = $this->resource->vendor;
        $locations = (int) $vendor->locations_count;
        $open = (int) $vendor->open_locations_count;
        $suspension = $vendor->status === VendorStatus::Suspended ? $vendor->latestSuspension : null;

        return [
            'id' => $vendor->id,
            /** @var string "VN-000012" */
            'number' => $vendor->displayNumber(),
            'shop_name' => $vendor->shop_name,
            'city' => [
                'id' => $vendor->city_id,
                'name' => $this->resource->city?->name,
            ],
            'delivery_mode' => $vendor->delivery_mode,
            'status' => $vendor->status,
            'locations' => [
                'total' => $locations,
                /** @var int Always 0 for dark_store_stock: those locations take no orders themselves. */
                'open' => $vendor->delivery_mode->usesOwnLocations() ? $open : 0,
            ],
            /** @var VendorAttention|null The line under the status, most urgent first. Null when all is fine. */
            'attention' => VendorAttention::for($vendor, $locations, $open),
            /** @var string|null The first last day of the licences this vendor needs, 2027-01-15. */
            'licence_ends_on' => $vendor->nextLicenceEnd()?->toDateString(),
            /** Only while suspended. */
            'suspension' => $suspension === null ? null : new VendorEventResource($suspension),
            'joined_at' => $vendor->approved_at->toIso8601String(),
        ];
    }
}

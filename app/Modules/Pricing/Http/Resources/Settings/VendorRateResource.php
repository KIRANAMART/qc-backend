<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Settings;

use App\Modules\Pricing\Application\Commission\VendorRateView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The commission of one vendor.
 *
 * @property VendorRateView $resource
 */
final class VendorRateResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        [$vendor, $own, $default] = [$this->resource->vendor, $this->resource->own, $this->resource->default];

        return [
            'vendor_id' => $vendor->id,
            // VN-000012
            'vendor_number' => $vendor->number,
            'vendor_name' => $vendor->name,
            'city_id' => $vendor->cityId,
            'city_name' => $vendor->cityName,
            // False: suspended.
            'active' => $vendor->active,
            // False: the vendor pays the default.
            'own' => $own !== null,
            /** @var float What counts now. */
            'percent' => ($own ?? $default)->rate_bps / 100,
            /** @var float */
            'default_percent' => $default->rate_bps / 100,
            // For the next change. 0: no own rate yet.
            'version' => $own->version ?? 0,
            // Null: the system, or no own rate.
            'changed_by_name' => $own?->updated_by_name,
            // Null: no own rate.
            'changed_at' => $own?->updated_at->toIso8601String(),
        ];
    }
}

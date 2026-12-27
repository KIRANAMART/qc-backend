<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Http\Resources\Vendor;

use App\Modules\Pricing\Application\VendorPrices\ChangedListingPrices;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property ChangedListingPrices $resource */
final class ChangedListingPricesResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            // Listing ids that have the price now.
            'done' => $this->resource->done,
            // These stay as they were.
            'failed' => $this->resource->failed,
        ];
    }
}

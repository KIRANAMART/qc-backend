<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources\Vendor;

use App\Modules\Inventory\Application\VendorStock\ChangedVendorStock;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property ChangedVendorStock $resource */
final class ChangedVendorStockResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            // Listing ids that have the number now.
            'done' => $this->resource->done,
            // These stay as they were. on_hand and reserved are the numbers of now.
            'failed' => $this->resource->failed,
        ];
    }
}

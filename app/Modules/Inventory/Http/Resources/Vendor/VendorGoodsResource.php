<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources\Vendor;

use App\Modules\Inventory\Domain\Models\VendorGoods;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * New goods you added.
 *
 * @property VendorGoods $resource
 */
final class VendorGoodsResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            // For Undo.
            'id' => $this->resource->id,
            'listing_id' => $this->resource->listing_id,
            'pieces' => $this->resource->pieces,
            // It was marked as sold out and is on sale again.
            'sold_again' => $this->resource->sold_again,
            'undone' => $this->resource->undone_at !== null,
            'added_by_name' => $this->resource->created_by_name,
            'added_at' => $this->resource->created_at->toIso8601String(),
        ];
    }
}

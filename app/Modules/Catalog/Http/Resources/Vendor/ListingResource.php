<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Vendor;

use App\Modules\Catalog\Application\Listings\ListingRow;
use App\Modules\Catalog\Http\Resources\ImageSummaryResource;
use App\Modules\Identity\Contracts\CurrentVendorUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One pack size of the vendor at one location.
 *
 * @property ListingRow $resource
 */
final class ListingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $listing = $this->resource->listing;
        $product = $this->resource->product;
        $packSize = $listing->variant;

        return [
            'id' => $listing->id,
            /** @var array{id: string, number: string, name: string, brand: string|null, image: ImageSummaryResource|null} From our catalog, you can't change it. */
            'product' => [
                'id' => $product->id,
                'number' => $product->displayNumber(),
                'name' => $product->name,
                'brand' => $product->brand?->name,
                'image' => $this->resource->image === null ? null : new ImageSummaryResource($this->resource->image),
            ],
            /** @var array{id: string, label: string, detail: string|null, mrp_paise: int|null, barcode: string|null} label: "500 ml". detail: what else tells it apart, e.g. "Kesar". */
            'pack_size' => [
                'id' => $packSize->id,
                'label' => $packSize->label(),
                'detail' => $this->resource->detail,
                'mrp_paise' => $packSize->mrp_paise,
                'barcode' => $packSize->barcode,
            ],
            // Null when your stock is in our dark stores. Names: GET /vendor/v1/partners/locations.
            'location_id' => $listing->location_id,
            // live: customers can buy it. to_finish: the first price or stock count is missing. stopped: we took it off sale.
            'status' => $this->resource->status,
            'stopped_because' => $this->resource->stoppedBecause,
            /** @var array{at: string, by_name: string|null, by_you: bool}|null Your own switch; null = on. Kept while the status is to_finish or stopped. */
            'paused' => $listing->paused_at === null ? null : [
                'at' => $listing->paused_at->toIso8601String(),
                'by_name' => $listing->paused_by_name,
                'by_you' => $listing->paused_by_id !== null && $listing->paused_by_id === app(CurrentVendorUser::class)->id(),
            ],
            // Your selling price with GST. Null = not set yet.
            'price_paise' => $this->resource->pricePaise,
            // Pieces left to sell. Null = never counted.
            'stock' => $this->resource->stock,
            /** @var bool Customers see "Out of stock". */
            'out_of_stock' => $this->resource->stock !== null && $this->resource->stock <= 0,
            // The same pack size at your other locations.
            'also_at' => $this->resource->alsoAt,
            'added_at' => $listing->created_at->toIso8601String(),
        ];
    }
}

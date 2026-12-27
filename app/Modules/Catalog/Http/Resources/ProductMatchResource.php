<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Application\ProductRequests\ProductMatch;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A catalog product that may be the requested one.
 *
 * @property ProductMatch $resource
 */
final class ProductMatchResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $product = $this->resource->product;

        return [
            // same_barcode: it can't become a second product.
            'match' => $this->resource->kind,
            'product_id' => $product->id,
            'number' => $product->displayNumber(),
            'name' => $product->name,
            'brand_name' => $product->brand?->name,
            'sold_as' => $product->sold_as,
            // Only an active product can take the vendor in.
            'status' => $product->status,
            /** @var ImageSummaryResource|null The main image. */
            'image' => $this->resource->image === null ? null : new ImageSummaryResource($this->resource->image),
            /** @var list<array{id: string, label: string, mrp_paise: int|null, barcode: string|null, status: 'active'|'hidden'}> */
            'pack_sizes' => $product->variants->map(fn (ProductVariant $variant): array => [
                'id' => $variant->id,
                'label' => $variant->label(),
                'mrp_paise' => $variant->mrp_paise,
                'barcode' => $variant->barcode,
                'status' => $variant->status->value,
            ])->values()->all(),
            /** @var list<array{request_size_id: string, pack_size_id: string, same: 'barcode'|'size'}> Sizes of the vendor that fit a pack size. */
            'sizes' => $this->resource->sizes,
        ];
    }
}

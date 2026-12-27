<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Application\Products\ProductGap;
use App\Modules\Catalog\Application\Products\ProductListItem;
use App\Modules\Catalog\Domain\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of Catalog > Products.
 *
 * @property ProductListItem $resource
 */
final class ProductListItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $product = $this->resource->product;

        return [
            'id' => $product->id,
            /** @var string PR-000482 */
            'number' => $product->displayNumber(),
            'name' => $product->name,
            /** @var array{id: string, name: string}|null */
            'brand' => $product->brand === null ? null : ['id' => $product->brand->id, 'name' => $product->brand->name],
            /** @var bool "No brand" was picked. With brand null and this false, nobody picked yet. */
            'unbranded' => $product->unbranded,
            /** @var array{id: string, path: list<string>} path: names from the main category down. */
            'category' => ['id' => $product->category_id, 'path' => array_map(fn (Category $step): string => $step->name, $this->resource->path)],
            /** @var ImageSummaryResource|null The main image. */
            'image' => $this->resource->image === null ? null : new ImageSummaryResource($this->resource->image),
            /** @var int */
            'pack_sizes' => $product->variants->count(),
            /** @var int|null Lowest MRP of its pack sizes. */
            'from_mrp_paise' => $product->variants->min('mrp_paise'),
            'status' => $product->status,
            // Why customers don't see it: the first reason that fits. Null = they can.
            'hidden_because' => $this->resource->hiddenBecause,
            /** @var list<array{field: string, message: string}> What a draft still needs before it can be active. */
            'missing' => array_map(fn (ProductGap $gap): array => $gap->toArray(), $this->resource->missing),
            /** @var string|null "500 ml": the pack size whose SKU or barcode was searched. */
            'matched_pack_size' => $this->resource->match?->label(),
            'version' => $product->version,
            'updated_by' => $product->updated_by_name,
            'updated_at' => $product->updated_at->toIso8601String(),
        ];
    }
}

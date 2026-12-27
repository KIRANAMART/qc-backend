<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Application\Brands\BrandView;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A brand as staff see it in Catalog > Brands.
 *
 * @property BrandView $resource
 */
final class BrandResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $brand = $this->resource->brand;

        return [
            'id' => $brand->id,
            'name' => $brand->name,
            'price_rule' => $brand->price_rule,
            /** @var int|null Only with price_rule max_discount. */
            'max_discount_percent' => $brand->max_discount_percent,
            'status' => $brand->status,
            /** @var bool The brand owner is confirmed. */
            'registered' => $brand->registered_at !== null,
            'registered_at' => $brand->registered_at?->toIso8601String(),
            /** @var string|null Staff member who ticked "Registered brand". */
            'registered_by' => $brand->registered_by_name,
            /** @var ImageSummaryResource|null The logo. */
            'image' => $this->resource->image === null ? null : new ImageSummaryResource($this->resource->image),
            /** @var int All products of the brand, all statuses. */
            'products' => $this->resource->products,
            /** @var int Send it back when you update the brand. */
            'version' => $brand->version,
            /** @var string|null Staff member of the last change. */
            'updated_by' => $brand->updated_by_name,
            'created_at' => $brand->created_at->toIso8601String(),
            'updated_at' => $brand->updated_at->toIso8601String(),
        ];
    }
}

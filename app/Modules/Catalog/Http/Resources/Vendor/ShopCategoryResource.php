<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Vendor;

use App\Modules\Catalog\Application\VendorCatalog\ShopCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property ShopCategory $resource */
final class ShopCategoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->category->id,
            'parent_id' => $this->resource->category->parent_id,
            'name' => $this->resource->category->name,
            // Names from the main category down.
            'path' => $this->resource->path,
            // Products sit only here, so only these can be picked for a new product.
            'holds_products' => $this->resource->holdsProducts,
            'food' => $this->resource->food,
            'medicine' => $this->resource->medicine,
        ];
    }
}

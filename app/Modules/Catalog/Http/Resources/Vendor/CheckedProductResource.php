<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources\Vendor;

use App\Modules\Catalog\Application\VendorRequests\CheckedProduct;
use App\Modules\Catalog\Domain\Models\VendorProductRequestSize;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property CheckedProduct $resource */
final class CheckedProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $waiting = $this->resource->waiting;

        return [
            /** @var CatalogProductResource|null We have exactly this barcode: add it, no request needed. */
            'product' => $this->resource->product === null ? null : new CatalogProductResource($this->resource->product),
            /** @var string|null We have the barcode, but in this main category, which you are not registered for. */
            'outside_group' => $this->resource->outsideGroup,
            /** @var list<CatalogProductResource> Up to 5 with a name like it, best first. Empty for a barcode. */
            'similar' => CatalogProductResource::collection($this->resource->similar),
            /** @var array{id: string, number: string, name: string, sizes: list<string>, sent_at: string}|null You asked for it already. */
            'waiting_request' => $waiting === null ? null : [
                'id' => $waiting->id,
                'number' => $waiting->displayNumber(),
                'name' => $waiting->name,
                'sizes' => $waiting->sizes->map(fn (VendorProductRequestSize $size): string => $size->label())->values()->all(),
                'sent_at' => $waiting->sent_at->toIso8601String(),
            ],
        ];
    }
}

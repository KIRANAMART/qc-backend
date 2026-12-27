<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Application\ProductRequests\ProductRequestRow;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of Catalog > Approvals.
 *
 * @property ProductRequestRow $resource
 */
final class ProductRequestListItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $sent = $this->resource->request;

        return [
            'id' => $sent->id,
            /** @var string NP-000214. Works in the address too. */
            'number' => $sent->displayNumber(),
            'status' => $sent->status,
            'name' => $sent->name,
            /** @var string|null As the vendor wrote it. */
            'brand_name' => $sent->brand_name,
            /** @var bool The vendor picked "No brand". */
            'unbranded' => $sent->unbranded,
            /** @var array{id: string, name: string}|null The brand in our list. Null with a brand_name = new to us. */
            'brand' => $this->resource->brand === null ? null : ['id' => $this->resource->brand->id, 'name' => $this->resource->brand->name],
            /** @var array{id: string, path: list<string>} path: names from the main category down. */
            'category' => ['id' => $sent->category_id, 'path' => $this->resource->path],
            /** @var array{id: string, number: string, name: string}|null */
            'vendor' => $this->resource->shop === null ? null : ['id' => $this->resource->shop->id, 'number' => $this->resource->shop->number, 'name' => $this->resource->shop->name],
            /** @var string|null Main photo. The link ends after a few minutes. */
            'photo_url' => $this->resource->photoUrl,
            // Is it in the catalog already?
            'match' => $sent->match,
            'sent_at' => $sent->sent_at->toIso8601String(),
            'decision' => $sent->decision,
            /** @var array{id: string, number: string, name: string}|null What it became. */
            'product' => $sent->product === null ? null : ['id' => $sent->product->id, 'number' => $sent->product->displayNumber(), 'name' => $sent->product->name],
            'reject_reason' => $sent->reject_reason,
            'decided_by' => $sent->decided_by_name,
            'decided_at' => $sent->decided_at?->toIso8601String(),
        ];
    }
}

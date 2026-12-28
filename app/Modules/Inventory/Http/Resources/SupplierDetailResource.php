<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\Suppliers\SupplierDetail;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The page of a supplier. Its orders come from GET purchase-orders with supplier_id.
 *
 * @property SupplierDetail $resource
 */
final class SupplierDetailResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'supplier' => new SupplierResource($this->resource->view),
            /** @var int|null Of the pieces we ordered, in orders that ended in the last 90 days. Null = there was none. */
            'came_in_percent' => $this->resource->cameInPercent,
            // Deliveries of the last 90 days after the day we expected them.
            'late_deliveries' => $this->resource->lateDeliveries,
            /** @var list<array{pack_size_id: string, product: string, sku: string, price_paise: int, price_before_paise: int|null, bought_on: string}> Bought last, up to 20. Prices of one piece without GST. */
            'last_products' => $this->resource->products,
        ];
    }
}

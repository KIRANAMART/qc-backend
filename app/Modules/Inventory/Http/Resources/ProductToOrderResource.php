<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\PurchaseOrders\ProductToOrder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A product for a new line of a purchase order.
 *
 * @property ProductToOrder $resource
 */
final class ProductToOrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $last = $this->resource->lastBought;

        return [
            'pack_size' => new StockPackSizeResource([$this->resource->packSize, $this->resource->picture]),
            /** @var int|null The price with GST can't be above it. */
            'mrp_paise' => $this->resource->packSize->mrpPaise,
            // Percent. 0 for a supplier without GSTIN.
            'gst_rate' => $this->resource->gstRate,
            /** @var int In the store, without the reserved ones. */
            'available' => $this->resource->stock?->available() ?? 0,
            /** @var int|null */
            'reorder_level' => $this->resource->stock?->reorder_level,
            // Ordered already and not here yet.
            'on_order' => $this->resource->onOrder,
            /** @var int|null Fills the shelf to twice the level. Null = no reorder level. */
            'suggested_pieces' => $this->resource->suggestedPieces,
            /** @var int|null To start with, without GST: the last price of this supplier, else the buying cost of the store. */
            'price_paise' => $this->resource->pricePaise,
            /** @var array{supplier_id: string, supplier_name: string, price_paise: int, sent_on: string}|null From any supplier. */
            'last_bought' => $last === null ? null : ['supplier_id' => $last->supplierId, 'supplier_name' => $last->supplierName, 'price_paise' => $last->paise, 'sent_on' => $last->sentOn],
            // False = a medicine, and this supplier does not sell medicines. It can't be ordered here.
            'supplier_sells_it' => $this->resource->supplierSellsIt,
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\LowStock\LowStockRow;
use App\Modules\Inventory\Domain\Enums\LowStockStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A product that is low or sold out in a store.
 *
 * @property LowStockRow $resource
 */
final class LowStockResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'stock_item' => new StockItemResource($this->resource->stock),
            /** @var LowStockStatus out | low | enough_ordered */
            'status' => $this->resource->status,
            // Ordered from a supplier and not here yet.
            'on_order' => $this->resource->onOrder,
            // Fills the shelf to twice the level. Null = no reorder level.
            'suggested_order' => $this->resource->suggestedOrder,
        ];
    }
}

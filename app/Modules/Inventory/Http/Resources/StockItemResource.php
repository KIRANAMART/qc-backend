<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Resources;

use App\Modules\Inventory\Application\Stock\StockItemView;
use App\Modules\Inventory\Domain\Enums\StockStatus;
use App\Modules\Inventory\Domain\ReorderLevel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One pack size in one of our stores.
 *
 * @property StockItemView $resource
 */
final class StockItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        [$item, $store] = [$this->resource->item, $this->resource->store];

        return [
            'id' => $item->id,
            /** @var array{id: string, code: string, name: string} */
            'store' => ['id' => $store->id, 'code' => $store->code, 'name' => $store->name],
            /** @var StockPackSizeResource|null Null = removed from the catalog. */
            'pack_size' => $this->resource->packSize === null ? null : new StockPackSizeResource([$this->resource->packSize, $this->resource->picture]),
            // Pieces in the store.
            'on_hand' => $item->on_hand,
            // Of these, promised to orders or waiting for the approval of an adjustment.
            'reserved' => $item->reserved,
            /** @var int On hand without the reserved ones: this is sold. */
            'available' => $item->available(),
            // Null = no warning.
            'reorder_level' => $item->reorder_level,
            // Send it back when you change the level.
            'level_version' => $item->version,
            /** @var StockStatus in_stock | low | out */
            'status' => ReorderLevel::status($item->available(), $item->reorder_level),
            // False = the store does not keep it any more.
            'kept' => $item->kept,
            /** @var string|null Last change of on_hand or reserved. */
            'stock_changed_at' => $item->stock_changed_at?->toIso8601String(),
        ];
    }
}

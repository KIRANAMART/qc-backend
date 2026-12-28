<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Inventory\Domain\Enums\AdjustmentStatus;
use App\Modules\Inventory\Domain\Models\StockAdjustment;
use App\Modules\Inventory\Domain\Models\StockItem;

/** GET /admin/v1/inventory/stock/{stock_item}/reserved. KAN-503 adds the orders. */
final class ListReservedPieces
{
    /** @return list<ReservedPieces> oldest first */
    public function __invoke(StockItem $item): array
    {
        return array_values(StockAdjustment::query()->where('stock_item_id', $item->id)->where('status', AdjustmentStatus::Waiting)->where('quantity', '<', 0)->orderBy('id')->get()
            ->map(fn (StockAdjustment $adjustment): ReservedPieces => new ReservedPieces('adjustment', $adjustment->id, $adjustment->displayNumber(), $adjustment->heldPieces(), $adjustment->created_at))
            ->all());
    }
}

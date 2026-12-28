<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Inventory\Domain\Enums\AdjustmentStatus;
use App\Modules\Inventory\Domain\Models\StockAdjustment;
use App\Modules\Inventory\Domain\Models\StockBatch;
use App\Modules\Inventory\Domain\Models\StockItem;
use Illuminate\Support\Carbon;

/** GET /admin/v1/inventory/stock/{stock_item}/reserved. KAN-503 adds the orders. */
final class ListReservedPieces
{
    /** @return list<ReservedPieces> adjustments and then batches that are too old, each oldest first */
    public function __invoke(StockItem $item): array
    {
        $adjustments = array_values(StockAdjustment::query()->where('stock_item_id', $item->id)->where('status', AdjustmentStatus::Waiting)->where('quantity', '<', 0)->orderBy('id')->get()
            ->map(fn (StockAdjustment $adjustment): ReservedPieces => new ReservedPieces('adjustment', $adjustment->id, $adjustment->displayNumber(), $adjustment->heldPieces(), $adjustment->created_at))
            ->all());

        return [...$adjustments, ...array_values(StockBatch::query()->where('stock_item_id', $item->id)->where('blocked', '>', 0)->orderBy('seq')->get()
            ->map(fn (StockBatch $batch): ReservedPieces => new ReservedPieces('expired_batch', $batch->id, $batch->batch_number ?? 'Without number', $batch->blocked, Carbon::parse($batch->sell_until, 'Asia/Kolkata')->addDay()))
            ->all())];
    }
}

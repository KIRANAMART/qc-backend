<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Inventory\Domain\Enums\AdjustmentStatus;
use App\Modules\Inventory\Domain\Models\StockAdjustment;
use App\Modules\Inventory\Domain\Models\StockBatch;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\Models\StockReservationLine;
use Illuminate\Support\Carbon;

/** GET /admin/v1/inventory/stock/{stock_item}/reserved */
final class ListReservedPieces
{
    /** @return list<ReservedPieces> orders, adjustments and then batches that are too old, each oldest first */
    public function __invoke(StockItem $item): array
    {
        $orders = array_values(StockReservationLine::query()->with('reservation')->where('stock_item_id', $item->id)->where('held', '>', 0)->orderBy('id')->get()
            ->map(fn (StockReservationLine $line): ReservedPieces => new ReservedPieces($line->reservation->committed_at === null ? 'payment' : 'order',
                $line->reservation->order_id, $line->reservation->order_number, $line->held, $line->reservation->reserved_at))
            ->all());
        $adjustments = array_values(StockAdjustment::query()->where('stock_item_id', $item->id)->where('status', AdjustmentStatus::Waiting)->where('quantity', '<', 0)->orderBy('id')->get()
            ->map(fn (StockAdjustment $adjustment): ReservedPieces => new ReservedPieces('adjustment', $adjustment->id, $adjustment->displayNumber(), $adjustment->heldPieces(), $adjustment->created_at))
            ->all());

        return [...$orders, ...$adjustments, ...array_values(StockBatch::query()->where('stock_item_id', $item->id)->where('blocked', '>', 0)->orderBy('seq')->get()
            ->map(fn (StockBatch $batch): ReservedPieces => new ReservedPieces('expired_batch', $batch->id, $batch->batch_number ?? 'Without number', $batch->blocked, Carbon::parse($batch->sell_until, 'Asia/Kolkata')->addDay()))
            ->all())];
    }
}

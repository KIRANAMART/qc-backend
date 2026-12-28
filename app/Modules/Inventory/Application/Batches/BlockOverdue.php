<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Batches;

use App\Modules\Inventory\Application\Stock\ChangeStock;
use App\Modules\Inventory\Application\Stock\StockChange;
use App\Modules\Inventory\Domain\Enums\AdjustmentStatus;
use App\Modules\Inventory\Domain\Models\StockAdjustment;
use App\Modules\Inventory\Domain\Models\StockBatch;
use App\Modules\Inventory\Domain\Models\StockItem;

/**
 * Takes batches past their last day to sell off sale, and puts one back whose date was corrected. The pieces stay on hand
 * until somebody takes them off the shelf with an adjustment. What orders were promised stays promised.
 */
final class BlockOverdue
{
    public function __construct(private readonly ChangeStock $change) {}

    /**
     * Inside a transaction, with the items locked.
     *
     * @param  list<StockItem>  $items
     */
    public function __invoke(array $items): void
    {
        $ids = array_map(fn (StockItem $item): string => $item->id, $items);
        $batches = StockBatch::query()->whereIn('stock_item_id', $ids)->where('pieces', '>', 0)->orderBy('seq')->get()->groupBy('stock_item_id');
        // An adjustment that waits holds its pieces already.
        $held = StockAdjustment::query()->toBase()->whereIn('stock_item_id', $ids)->where('status', AdjustmentStatus::Waiting->value)->where('quantity', '<', 0)->whereNotNull('batch_id')
            ->groupBy('batch_id')->selectRaw('batch_id, -sum(quantity) AS pieces')->pluck('pieces', 'batch_id');
        $changes = [];
        foreach ($items as $item) {
            $available = $item->available();
            $more = [];
            foreach ($batches[$item->id] ?? [] as $batch) {
                $difference = ($batch->isPastSelling() ? max(0, $batch->pieces - (int) ($held[$batch->id] ?? 0)) : 0) - $batch->blocked;
                if ($difference < 0) {
                    $changes[] = StockChange::block($item, $batch->id, $difference);
                    $available -= $difference;
                } elseif ($difference > 0) {
                    $more[$batch->id] = $difference;
                }
            }
            foreach ($more as $batchId => $pieces) {
                $pieces = min($pieces, $available);
                if ($pieces > 0) {
                    $changes[] = StockChange::block($item, (string) $batchId, $pieces);
                    $available -= $pieces;
                }
            }
        }
        if ($changes !== []) {
            ($this->change)($changes);
        }
    }
}

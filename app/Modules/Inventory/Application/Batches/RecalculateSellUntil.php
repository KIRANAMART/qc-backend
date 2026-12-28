<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Batches;

use App\Modules\Catalog\Contracts\PackSizes\FindsSupplyFacts;
use App\Modules\Inventory\Application\Stock\LockStock;
use App\Modules\Inventory\Domain\Models\StockBatch;
use App\Modules\Inventory\Domain\SellUntil;
use Illuminate\Support\Facades\DB;

/** Somebody corrected the shelf life in the catalog, so the last day to sell of the batches on the shelf moves. */
final class RecalculateSellUntil
{
    public function __construct(
        private readonly FindsSupplyFacts $facts,
        private readonly LockStock $lock,
        private readonly BlockOverdue $block,
    ) {}

    /** @param  list<string>  $packSizeIds */
    public function __invoke(array $packSizeIds): void
    {
        $facts = $this->facts->of($packSizeIds);
        $moved = StockBatch::query()->whereIn('pack_size_id', array_keys($facts))->where('pieces', '>', 0)->whereNotNull('expires_on')->get()
            ->filter(fn (StockBatch $batch): bool => $batch->sell_until !== SellUntil::of((string) $batch->expires_on, $facts[$batch->pack_size_id]->shelfLifeDays));
        foreach ($moved->pluck('stock_item_id')->unique()->sort()->chunk(100) as $items) {
            DB::transaction(function () use ($items, $facts): void {
                $locked = $this->lock->some(array_values($items->all()));
                foreach (StockBatch::query()->whereIn('stock_item_id', array_keys($locked))->where('pieces', '>', 0)->whereNotNull('expires_on')->get() as $batch) {
                    $batch->update(['sell_until' => SellUntil::of((string) $batch->expires_on, $facts[$batch->pack_size_id]->shelfLifeDays)]);
                }
                ($this->block)(array_values($locked));
            });
        }
    }
}

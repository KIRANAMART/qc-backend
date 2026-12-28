<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Batches;

use App\Modules\Inventory\Domain\Enums\BatchTab;
use App\Modules\Inventory\Domain\IndianDay;
use App\Modules\Inventory\Domain\Models\StockBatch;
use App\Modules\Inventory\Domain\Models\StockItem;
use Illuminate\Database\Eloquent\Builder;

/** Batches of our own goods with pieces left, and what each tab of the report means. */
final class BatchesOnShelf
{
    /** For sum() and count(): how many, and what they cost us. Pieces whose cost nobody knows count as 0. */
    public const SUMS = 'count(*) AS batches, coalesce(sum(pieces), 0) AS pieces, coalesce(sum(pieces * cost_paise), 0) AS value_paise';

    /**
     * @param  list<string>  $storeIds
     * @return Builder<StockBatch>
     */
    public static function query(array $storeIds): Builder
    {
        return StockBatch::query()->whereIn('store_id', $storeIds)->where('pieces', '>', 0)->whereIn('stock_item_id', StockItem::ours()->select('id'));
    }

    /**
     * @param  Builder<StockBatch>  $query
     * @return Builder<StockBatch>
     */
    public static function tab(Builder $query, BatchTab $tab, int $days): Builder
    {
        return match ($tab) {
            BatchTab::Soon => $query->whereBetween('sell_until', [IndianDay::today(), IndianDay::in($days)]),
            BatchTab::TakeOff => $query->where('sell_until', '<', IndianDay::today()),
            BatchTab::NoDate => $query->whereNull('expires_on'),
            BatchTab::All => $query,
        };
    }
}

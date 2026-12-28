<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\Models\StockMovement;
use Illuminate\Support\Carbon;

/**
 * What must be on the shelf when nothing is wrong. Goods of an order leave the shelf and the stock at the same moment, when
 * they are packed (KAN-496, not confirmed yet), so that is on_hand, with the reserved pieces. If stock should go down when the
 * order is confirmed, add here what is confirmed and not packed; nothing else in the counts depends on it (docs/stock.md).
 */
final class ExpectedOnShelf
{
    /** @param  StockItem|null  $item  locked, or null when the store never had this product */
    public function at(?StockItem $item, Carbon $moment): int
    {
        if ($item === null) {
            return 0;
        }
        // A phone without network sends the count later: take back what happened since.
        $since = (int) StockMovement::query()->where('stock_item_id', $item->id)->where('created_at', '>', $moment)->sum('quantity');

        return max(0, $item->on_hand - $since);
    }
}

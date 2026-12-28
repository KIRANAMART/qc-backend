<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Stock;

use App\Modules\Inventory\Application\Stock\DescribeStock;
use App\Modules\Inventory\Application\Stock\StopKeeping;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Http\Resources\StockItemResource;

/**
 * @tags Stock
 */
final class StopKeepingController
{
    /**
     * Stop keeping a product in a store.
     *
     * It leaves the lists of this store and the shop. The ledger stays, and it comes back when goods come in. 409
     * STOCK_STILL_THERE while pieces are on hand. Needs permission inventory.overview.edit.
     */
    public function __invoke(StockItem $stock_item, StopKeeping $stop, DescribeStock $describe): StockItemResource
    {
        return new StockItemResource($describe->one($stop($stock_item->id)));
    }
}

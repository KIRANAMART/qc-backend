<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Batches;

use App\Modules\Inventory\Application\Batches\ListItemBatches;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Http\Resources\StockBatchResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Batches and expiry
 */
final class ListItemBatchesController
{
    /**
     * List the batches of a stock item.
     *
     * In the order they are packed: the one that ends first is first. Needs permission inventory.batches.view.
     */
    public function __invoke(StockItem $stock_item, ListItemBatches $list): AnonymousResourceCollection
    {
        return StockBatchResource::collection($list($stock_item));
    }
}

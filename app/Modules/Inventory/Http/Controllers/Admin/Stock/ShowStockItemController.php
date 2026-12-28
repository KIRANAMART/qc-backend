<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Stock;

use App\Modules\Inventory\Application\Stock\ShowStockItem;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Http\Resources\StockItemDetailResource;

/**
 * @tags Stock
 */
final class ShowStockItemController
{
    /**
     * Show a stock item.
     *
     * With the value of a piece, to say before saving if an adjustment needs an approval. Needs permission
     * inventory.overview.view.
     */
    public function __invoke(StockItem $stock_item, ShowStockItem $show): StockItemDetailResource
    {
        return new StockItemDetailResource($show($stock_item));
    }
}

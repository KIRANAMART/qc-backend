<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Stock;

use App\Modules\Inventory\Application\Stock\DescribeStock;
use App\Modules\Inventory\Application\Stock\SetReorderLevel;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Http\Requests\Admin\Stock\SetReorderLevelRequest;
use App\Modules\Inventory\Http\Resources\StockItemResource;

/**
 * @tags Stock
 */
final class SetReorderLevelController
{
    /**
     * Set the reorder level of a product.
     *
     * In this store, or with all_city_stores in all stores of the city that keep it and that you look after.
     * meta.changed_stores says in how many it is different now. 409 STOCK_LEVEL_VERSION_CONFLICT when somebody else changed it
     * meanwhile. Needs permission inventory.overview.edit.
     */
    public function __invoke(StockItem $stock_item, SetReorderLevelRequest $request, SetReorderLevel $set, DescribeStock $describe): StockItemResource
    {
        $changed = $set($stock_item, $request->level(), (int) $request->validated('version'), $request->boolean('all_city_stores'));

        return (new StockItemResource($describe->one($stock_item->refresh())))->additional(['meta' => ['changed_stores' => $changed]]);
    }
}

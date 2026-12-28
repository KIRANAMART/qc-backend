<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Counts;

use App\Modules\Inventory\Application\Counts\DescribeCounts;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Inventory\Http\Resources\StockCountResource;

/**
 * @tags Stock counts
 */
final class ShowCountController
{
    /**
     * Show a stock count.
     *
     * By id or number (SC-000015). Needs permission inventory.audits.view.
     */
    public function __invoke(StockCount $stock_count, DescribeCounts $describe): StockCountResource
    {
        return new StockCountResource($describe->one($stock_count));
    }
}

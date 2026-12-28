<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Counts;

use App\Modules\Inventory\Application\Counts\CancelCount;
use App\Modules\Inventory\Application\Counts\DescribeCounts;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Inventory\Http\Resources\StockCountResource;

/**
 * @tags Stock counts
 */
final class CancelCountController
{
    /**
     * Cancel a stock count.
     *
     * Only while it is counted; the stock stays as it is. 409 COUNT_NOT_COUNTING. Needs permission inventory.audits.edit.
     */
    public function __invoke(StockCount $stock_count, CancelCount $cancel, DescribeCounts $describe): StockCountResource
    {
        return new StockCountResource($describe->one($cancel($stock_count->id)));
    }
}

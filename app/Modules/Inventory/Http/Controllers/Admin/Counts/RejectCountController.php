<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Counts;

use App\Modules\Inventory\Application\Counts\DescribeCounts;
use App\Modules\Inventory\Application\Counts\RejectCount;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Inventory\Http\Requests\Admin\RejectStockRequest;
use App\Modules\Inventory\Http\Resources\StockCountResource;

/**
 * @tags Stock counts
 */
final class RejectCountController
{
    /**
     * Reject a stock count.
     *
     * The stock stays as it is. 403 COUNT_IS_YOURS when you counted here, except as super admin. 409 COUNT_ALREADY_DECIDED
     * with decided_by. Needs permission inventory.audits.approve.
     */
    public function __invoke(StockCount $stock_count, RejectStockRequest $request, RejectCount $reject, DescribeCounts $describe): StockCountResource
    {
        return new StockCountResource($describe->one($reject($stock_count->id, $request->reason())));
    }
}

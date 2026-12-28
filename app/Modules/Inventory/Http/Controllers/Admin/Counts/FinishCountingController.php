<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Counts;

use App\Modules\Inventory\Application\Counts\DescribeCounts;
use App\Modules\Inventory\Application\Counts\FinishCounting;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Inventory\Http\Requests\Admin\Counts\FinishCountingRequest;
use App\Modules\Inventory\Http\Resources\StockCountResource;

/**
 * @tags Stock counts
 */
final class FinishCountingController
{
    /**
     * Finish the counting.
     *
     * With differences it waits for the review of somebody else (to_review), without any it is finished. 409:
     * COUNT_NOT_COMPLETE with left when products are not counted and leave_uncounted is not sent, COUNT_NOTHING_COUNTED,
     * COUNT_NOT_COUNTING. Needs permission inventory.audits.edit.
     */
    public function __invoke(StockCount $stock_count, FinishCountingRequest $request, FinishCounting $finish, DescribeCounts $describe): StockCountResource
    {
        return new StockCountResource($describe->one($finish($stock_count->id, $request->boolean('leave_uncounted'))));
    }
}

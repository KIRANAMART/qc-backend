<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Counts;

use App\Modules\Inventory\Application\Counts\ApproveCount;
use App\Modules\Inventory\Application\Counts\DescribeCounts;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Inventory\Http\Requests\Admin\Counts\ApproveCountRequest;
use App\Modules\Inventory\Http\Resources\StockCountResource;

/**
 * @tags Stock counts
 */
final class ApproveCountController
{
    /**
     * Approve a stock count.
     *
     * The differences are added to the stock of now, all or none; what was sold since the count stays sold. For
     * recount_line_ids a new count starts, see counted_again_in. 403 COUNT_IS_YOURS when you counted here, except as super
     * admin. 409: COUNT_LINES_BLOCKED with lines when more is reserved than would be left, COUNT_ALREADY_DECIDED with
     * decided_by. Needs permission inventory.audits.approve.
     */
    public function __invoke(StockCount $stock_count, ApproveCountRequest $request, ApproveCount $approve, DescribeCounts $describe): StockCountResource
    {
        return new StockCountResource($describe->one($approve($stock_count->id, $request->recountLineIds())));
    }
}

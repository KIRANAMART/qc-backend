<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Adjustments;

use App\Modules\Inventory\Application\Adjustments\ApproveAdjustment;
use App\Modules\Inventory\Application\Adjustments\ShowAdjustment;
use App\Modules\Inventory\Domain\Models\StockAdjustment;
use App\Modules\Inventory\Http\Resources\StockAdjustmentDetailResource;

/**
 * @tags Stock adjustments
 */
final class ApproveAdjustmentController
{
    /**
     * Approve a stock adjustment.
     *
     * The stock changes now. 403 ADJUSTMENT_IS_YOURS for your own one, except as super admin. 409 ADJUSTMENT_ALREADY_DECIDED
     * with decided_by. Needs permission inventory.adjustments.approve.
     */
    public function __invoke(StockAdjustment $stock_adjustment, ApproveAdjustment $approve, ShowAdjustment $show): StockAdjustmentDetailResource
    {
        return new StockAdjustmentDetailResource($show($approve($stock_adjustment->id)));
    }
}

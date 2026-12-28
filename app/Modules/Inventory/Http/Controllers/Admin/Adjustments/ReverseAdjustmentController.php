<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Adjustments;

use App\Modules\Inventory\Application\Adjustments\ReverseAdjustment;
use App\Modules\Inventory\Application\Adjustments\ShowAdjustment;
use App\Modules\Inventory\Domain\Models\StockAdjustment;
use App\Modules\Inventory\Http\Resources\StockAdjustmentDetailResource;

/**
 * @tags Stock adjustments
 */
final class ReverseAdjustmentController
{
    /**
     * Reverse a stock adjustment.
     *
     * A second movement takes it back, once. 409: ADJUSTMENT_NOT_REVERSIBLE, STOCK_NOT_AVAILABLE when found pieces are sold or
     * reserved already. Needs permission inventory.adjustments.create, and for a large one also inventory.adjustments.approve
     * (403 ADJUSTMENT_NEEDS_APPROVER).
     */
    public function __invoke(StockAdjustment $stock_adjustment, ReverseAdjustment $reverse, ShowAdjustment $show): StockAdjustmentDetailResource
    {
        return new StockAdjustmentDetailResource($show($reverse($stock_adjustment->id)));
    }
}

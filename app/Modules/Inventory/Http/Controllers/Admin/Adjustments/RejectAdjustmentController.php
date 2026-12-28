<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Adjustments;

use App\Modules\Inventory\Application\Adjustments\RejectAdjustment;
use App\Modules\Inventory\Application\Adjustments\ShowAdjustment;
use App\Modules\Inventory\Domain\Models\StockAdjustment;
use App\Modules\Inventory\Http\Requests\Admin\RejectStockRequest;
use App\Modules\Inventory\Http\Resources\StockAdjustmentDetailResource;

/**
 * @tags Stock adjustments
 */
final class RejectAdjustmentController
{
    /**
     * Reject a stock adjustment.
     *
     * The stock stays as it is, and the pieces can be sold again. 403 ADJUSTMENT_IS_YOURS for your own one, except as super
     * admin. 409 ADJUSTMENT_ALREADY_DECIDED with decided_by. Needs permission inventory.adjustments.approve.
     */
    public function __invoke(StockAdjustment $stock_adjustment, RejectStockRequest $request, RejectAdjustment $reject, ShowAdjustment $show): StockAdjustmentDetailResource
    {
        return new StockAdjustmentDetailResource($show($reject($stock_adjustment->id, $request->reason())));
    }
}

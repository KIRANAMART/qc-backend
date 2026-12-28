<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Adjustments;

use App\Modules\Inventory\Application\Adjustments\ShowAdjustment;
use App\Modules\Inventory\Domain\Models\StockAdjustment;
use App\Modules\Inventory\Http\Resources\StockAdjustmentDetailResource;

/**
 * @tags Stock adjustments
 */
final class ShowAdjustmentController
{
    /**
     * Show a stock adjustment.
     *
     * By id or number (AD-000214), with what helps to decide about it. Needs permission inventory.adjustments.view.
     */
    public function __invoke(StockAdjustment $stock_adjustment, ShowAdjustment $show): StockAdjustmentDetailResource
    {
        return new StockAdjustmentDetailResource($show($stock_adjustment));
    }
}

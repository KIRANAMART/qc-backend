<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Adjustments;

use App\Modules\Inventory\Application\Adjustments\CreateAdjustment;
use App\Modules\Inventory\Application\Adjustments\DescribeAdjustments;
use App\Modules\Inventory\Http\Requests\Admin\Adjustments\CreateAdjustmentRequest;
use App\Modules\Inventory\Http\Resources\StockAdjustmentResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Stock adjustments
 */
final class CreateAdjustmentController
{
    /**
     * Adjust the stock.
     *
     * Worth up to the limit it is saved at once. Above it (see approval_above_paise of the stock item) it has the status
     * waiting until somebody else decides, and what it takes out can't be sold meanwhile. 409: STOCK_CHANGED when on_hand is
     * not seen_on_hand any more, STOCK_NOT_AVAILABLE when it takes out more than is available (both with the new numbers),
     * BATCH_NOT_ENOUGH, IDEMPOTENCY_KEY_REUSED. Needs permission inventory.adjustments.create.
     *
     * @status 201
     */
    public function __invoke(CreateAdjustmentRequest $request, CreateAdjustment $create, DescribeAdjustments $describe): JsonResponse
    {
        return (new StockAdjustmentResource($describe->many([$create($request->adjustment())])[0]))->response()->setStatusCode(201);
    }
}

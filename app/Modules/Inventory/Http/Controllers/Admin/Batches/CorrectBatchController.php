<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Batches;

use App\Modules\Inventory\Application\Batches\CorrectBatch;
use App\Modules\Inventory\Application\Batches\DescribeBatches;
use App\Modules\Inventory\Domain\Models\StockBatch;
use App\Modules\Inventory\Http\Requests\Admin\Batches\CorrectBatchRequest;
use App\Modules\Inventory\Http\Resources\StockBatchResource;

/**
 * @tags Batches and expiry
 */
final class CorrectBatchController
{
    /**
     * Correct a batch.
     *
     * A wrong date or number, or a date for pieces that had none. With pieces only a part gets the new date; the answer is then
     * the new batch. The stock does not change, but pieces can go off sale or come back. 409: BATCH_VERSION_CONFLICT,
     * BATCH_NOT_ENOUGH. Needs permission inventory.batches.edit.
     */
    public function __invoke(StockBatch $stock_batch, CorrectBatchRequest $request, CorrectBatch $correct, DescribeBatches $describe): StockBatchResource
    {
        return new StockBatchResource($describe->many([$correct($stock_batch, $request->correction())])[0]);
    }
}

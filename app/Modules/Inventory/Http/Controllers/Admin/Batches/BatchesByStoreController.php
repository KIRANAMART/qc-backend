<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Batches;

use App\Modules\Inventory\Application\Batches\SumBatchesByStore;
use App\Modules\Inventory\Http\Requests\Admin\Batches\BatchesByStoreRequest;
use App\Modules\Inventory\Http\Resources\StoreExpiryResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Batches and expiry
 */
final class BatchesByStoreController
{
    /**
     * Expiry in all stores.
     *
     * One row for each store you look after, the one with the most to take off the shelf first. Needs permission
     * inventory.batches.view.
     */
    public function __invoke(BatchesByStoreRequest $request, SumBatchesByStore $sum): AnonymousResourceCollection
    {
        return StoreExpiryResource::collection($sum($request->daysAhead()));
    }
}

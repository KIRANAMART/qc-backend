<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Counts;

use App\Modules\Inventory\Application\Counts\DescribeCounts;
use App\Modules\Inventory\Application\Counts\StartCount;
use App\Modules\Inventory\Http\Requests\Admin\Counts\CountChoiceRequest;
use App\Modules\Inventory\Http\Resources\StockCountResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Stock counts
 */
final class StartCountController
{
    /**
     * Start a stock count.
     *
     * With everything of the scope that the store keeps; a store without any stock item gets all active products. The store
     * goes on selling. 409: COUNT_OVERLAPS with the other count, COUNT_LIMIT_REACHED, COUNT_IS_EMPTY. Needs permission
     * inventory.audits.create.
     *
     * @status 201
     */
    public function __invoke(CountChoiceRequest $request, StartCount $start, DescribeCounts $describe): JsonResponse
    {
        return (new StockCountResource($describe->one($start($request->choice()))))->response()->setStatusCode(201);
    }
}

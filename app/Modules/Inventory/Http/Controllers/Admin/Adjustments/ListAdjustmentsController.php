<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Adjustments;

use App\Modules\Inventory\Application\Adjustments\ListAdjustments;
use App\Modules\Inventory\Http\Requests\Admin\Adjustments\ListAdjustmentsRequest;
use App\Modules\Inventory\Http\Resources\StockAdjustmentResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Stock adjustments
 */
final class ListAdjustmentsController
{
    /**
     * List stock adjustments.
     *
     * Newest first, 20 per page (max 100); with status=waiting the oldest first. meta.status_counts: all of these days, and
     * all that wait. Only your cities and stores. Needs permission inventory.adjustments.view.
     */
    public function __invoke(ListAdjustmentsRequest $request, ListAdjustments $list): AnonymousResourceCollection
    {
        $page = $list($request->filters());

        return StockAdjustmentResource::collection($page->rows->withPath($request->url())->withQueryString())->additional(['meta' => ['status_counts' => $page->statusCounts]]);
    }
}

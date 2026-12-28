<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Counts;

use App\Modules\Inventory\Application\Counts\ListCounts;
use App\Modules\Inventory\Http\Requests\Admin\Counts\ListCountsRequest;
use App\Modules\Inventory\Http\Resources\StockCountResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Stock counts
 */
final class ListCountsController
{
    /**
     * List stock counts.
     *
     * The open ones first, then the newest, 20 per page (max 100). Only your cities and stores. Needs permission
     * inventory.audits.view.
     */
    public function __invoke(ListCountsRequest $request, ListCounts $list): AnonymousResourceCollection
    {
        return StockCountResource::collection($list($request->storeId(), $request->status(), $request->size())->withPath($request->url())->withQueryString());
    }
}

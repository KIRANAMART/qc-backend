<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin\Stock;

use App\Modules\Inventory\Application\Stock\ListStock;
use App\Modules\Inventory\Http\Requests\Admin\Stock\ListStockRequest;
use App\Modules\Inventory\Http\Resources\StockItemResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Stock
 */
final class ListStockController
{
    /**
     * List the stock of a store.
     *
     * Our own goods that the store keeps, also products that are hidden in the catalog, 20 per page (max 100).
     * meta.status_counts has the numbers for the tabs, for the same search and filters; a product can be in two of them. A
     * store outside your cities is 404. Needs permission inventory.overview.view.
     */
    public function __invoke(ListStockRequest $request, ListStock $list): AnonymousResourceCollection
    {
        $page = $list($request->filters());

        return StockItemResource::collection($page->rows->withPath($request->url())->withQueryString())->additional(['meta' => ['status_counts' => $page->statusCounts]]);
    }
}

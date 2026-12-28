<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Admin;

use App\Modules\Inventory\Application\LowStock\ListLowStock;
use App\Modules\Inventory\Http\Requests\Admin\ListLowStockRequest;
use App\Modules\Inventory\Http\Resources\LowStockResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Low stock
 */
final class ListLowStockController
{
    /**
     * List products that are low or sold out.
     *
     * Active products of our stores at or below their reorder level, or with nothing left to sell. Sold out first, then the
     * largest gap, 20 per page (max 100). meta.without_level: products without a reorder level, which show up only when they
     * are sold out. Only your cities and stores. Needs permission inventory.alerts.view.
     */
    public function __invoke(ListLowStockRequest $request, ListLowStock $list): AnonymousResourceCollection
    {
        $page = $list($request->filters());

        return LowStockResource::collection($page->rows->withPath($request->url())->withQueryString())
            ->additional(['meta' => ['status_counts' => $page->statusCounts, 'without_level' => $page->withoutLevel]]);
    }
}

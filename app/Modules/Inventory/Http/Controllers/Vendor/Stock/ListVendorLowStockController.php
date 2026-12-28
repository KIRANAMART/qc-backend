<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\Stock;

use App\Modules\Inventory\Application\VendorStock\ListVendorLowStock;
use App\Modules\Inventory\Http\Requests\Vendor\ListVendorLowStockRequest;
use App\Modules\Inventory\Http\Resources\Vendor\VendorStockResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags My stock
 */
final class ListVendorLowStockController
{
    /**
     * List my low stock.
     *
     * Products at or below their level, with nothing left, or marked as sold out: nothing to sell first, then the closest to
     * empty. Left out: never counted, paused and stopped ones. meta.without_level says how many products have no level yet. Needs
     * permission inventory.view.
     */
    public function __invoke(ListVendorLowStockRequest $request, ListVendorLowStock $list): AnonymousResourceCollection
    {
        $page = $list($request->filters());

        return VendorStockResource::collection($page->rows->withPath($request->url())->withQueryString())->additional(['meta' => ['status_counts' => $page->counts, 'without_level' => $page->withoutLevel]]);
    }
}

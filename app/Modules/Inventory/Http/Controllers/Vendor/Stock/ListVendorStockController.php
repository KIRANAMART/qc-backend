<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\Stock;

use App\Modules\Inventory\Application\VendorStock\ListVendorStock;
use App\Modules\Inventory\Http\Requests\Vendor\ListVendorStockRequest;
use App\Modules\Inventory\Http\Resources\Vendor\VendorStockResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags My stock
 */
final class ListVendorStockController
{
    /**
     * List my stock.
     *
     * One row per pack size and location that you sell, A to Z, 20 per page (max 100). When your stock is in our dark stores it is
     * one row per pack size, with the numbers of all stores together and per store. meta.status_counts has the numbers for the
     * tabs and for the button "Low stock", for the chosen location and never for the search. Needs permission inventory.view.
     */
    public function __invoke(ListVendorStockRequest $request, ListVendorStock $list): AnonymousResourceCollection
    {
        $page = $list($request->filters());

        return VendorStockResource::collection($page->rows->withPath($request->url())->withQueryString())->additional(['meta' => ['status_counts' => $page->counts, 'without_level' => $page->withoutLevel]]);
    }
}

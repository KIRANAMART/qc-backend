<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\Stock;

use App\Modules\Inventory\Application\VendorStock\SaveVendorCounts;
use App\Modules\Inventory\Http\Requests\Vendor\SaveVendorCountsRequest;
use App\Modules\Inventory\Http\Resources\Vendor\ChangedVendorStockResource;

/**
 * @tags My stock
 */
final class SaveVendorCountsController
{
    /**
     * Save what is on my shelf.
     *
     * Up to 100 products at once. Always 200: failed names the ones that were not saved, with STOCK_CHANGED (an order was packed or
     * somebody else typed meanwhile), STOCK_BELOW_RESERVED, LISTING_STOPPED, LISTING_NOT_FOUND, or STOCK_NEEDS_CONFIRMATION for
     * more than 500 pieces on top without confirm_unusual. The first number puts a product with a price on sale; a number never
     * takes the sold out mark away. 409 STOCK_COUNTED_BY_US when your stock is in our dark stores. Needs permission inventory.manage.
     */
    public function __invoke(SaveVendorCountsRequest $request, SaveVendorCounts $save): ChangedVendorStockResource
    {
        return new ChangedVendorStockResource($save($request->counts(), $request->boolean('confirm_unusual')));
    }
}

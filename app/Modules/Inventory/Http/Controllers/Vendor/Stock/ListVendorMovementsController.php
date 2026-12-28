<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\Stock;

use App\Modules\Inventory\Application\VendorStock\ListVendorMovements;
use App\Modules\Inventory\Http\Requests\Vendor\ListVendorMovementsRequest;
use App\Modules\Inventory\Http\Resources\Vendor\VendorMovementResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags My stock
 */
final class ListVendorMovementsController
{
    /**
     * Show the stock history of my product.
     *
     * Every change of the number, newest first, 20 at a time (max 100) with a cursor. The sold out switch is not in it: it changes no
     * number. Needs permission inventory.view.
     */
    public function __invoke(string $listing, ListVendorMovementsRequest $request, ListVendorMovements $list): AnonymousResourceCollection
    {
        return VendorMovementResource::collection($list(strtolower($listing), $request->storeId(), $request->size()));
    }
}

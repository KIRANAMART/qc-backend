<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\Stock;

use App\Modules\Inventory\Application\VendorStock\ListVendorReserved;
use App\Modules\Inventory\Http\Resources\Vendor\VendorReservedResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags My stock
 */
final class ListVendorReservedController
{
    /**
     * Show who holds my pieces.
     *
     * The open orders behind the column "In orders", oldest first. Needs permission inventory.view.
     */
    public function __invoke(string $listing, ListVendorReserved $list): AnonymousResourceCollection
    {
        return VendorReservedResource::collection($list(strtolower($listing)));
    }
}

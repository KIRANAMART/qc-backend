<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\Stock;

use App\Modules\Inventory\Application\VendorStock\MarkSoldOut;
use Illuminate\Http\Response;

/**
 * @tags My stock
 */
final class MarkSoldOutController
{
    /**
     * Mark my product as sold out.
     *
     * Customers see "Out of stock" at once. The number stays, and so do orders that are placed. Only "Sell it again" takes the mark
     * away. 409: STOCK_NOT_COUNTED, LISTING_STOPPED, STOCK_COUNTED_BY_US. Needs permission inventory.manage.
     */
    public function __invoke(string $listing, MarkSoldOut $mark): Response
    {
        $mark(strtolower($listing), true);

        return response()->noContent();
    }
}

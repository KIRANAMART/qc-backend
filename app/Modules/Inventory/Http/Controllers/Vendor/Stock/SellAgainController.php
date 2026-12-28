<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Vendor\Stock;

use App\Modules\Inventory\Application\VendorStock\MarkSoldOut;
use Illuminate\Http\Response;

/**
 * @tags My stock
 */
final class SellAgainController
{
    /**
     * Sell my product again.
     *
     * Takes the sold out mark away. With 0 pieces to sell it stays out of stock. 409: STOCK_NOT_COUNTED, LISTING_STOPPED,
     * STOCK_COUNTED_BY_US. Needs permission inventory.manage.
     */
    public function __invoke(string $listing, MarkSoldOut $mark): Response
    {
        $mark(strtolower($listing), false);

        return response()->noContent();
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\Listings;

/**
 * Pricing and Inventory say here that a listing has its first price or stock count, inside the transaction that saves it.
 * With both, a listing goes on sale by itself, unless the vendor paused it. Calling it again changes nothing, and stock 0
 * is a count too.
 */
interface MarksListingsReady
{
    /** @param  list<string>  $listingIds */
    public function priceSet(array $listingIds): void;

    /** @param  list<string>  $listingIds */
    public function stockCounted(array $listingIds): void;
}

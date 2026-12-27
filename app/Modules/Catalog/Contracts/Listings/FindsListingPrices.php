<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\Listings;

/**
 * Selling prices of vendor listings. The Pricing module binds the real one (docs/pricing.md), else nobody has a price
 * (NoListingPricesYet). Whoever saves the first price of a listing also calls MarksListingsReady::priceSet().
 */
interface FindsListingPrices
{
    /**
     * @param  list<string>  $listingIds
     * @return array<string, int> listing id => selling price in paise, including GST; without a price it is left out
     */
    public function of(array $listingIds): array;
}

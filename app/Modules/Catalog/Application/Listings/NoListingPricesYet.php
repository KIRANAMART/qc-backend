<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Contracts\Listings\FindsListingPrices;

/** Until the Pricing module exists. */
final class NoListingPricesYet implements FindsListingPrices
{
    public function of(array $listingIds): array
    {
        return [];
    }
}

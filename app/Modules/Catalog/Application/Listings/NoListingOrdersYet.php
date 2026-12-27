<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Contracts\Listings\CountsOpenListingOrders;

/** Until the Orders module exists. */
final class NoListingOrdersYet implements CountsOpenListingOrders
{
    public function of(array $listingIds): array
    {
        return [];
    }
}

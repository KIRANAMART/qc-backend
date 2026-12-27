<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\Listings;

/**
 * Orders with a vendor listing that are placed and not finished or cancelled yet. A listing can't be removed while there
 * are any. The Orders module binds the real count (KAN-86); until then there are none (NoListingOrdersYet).
 */
interface CountsOpenListingOrders
{
    /**
     * @param  list<string>  $listingIds
     * @return array<string, int> listing id => open orders; without any it is left out
     */
    public function of(array $listingIds): array;
}

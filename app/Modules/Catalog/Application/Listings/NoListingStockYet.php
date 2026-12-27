<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Contracts\Listings\FindsListingStock;

/** Until the Inventory module exists. */
final class NoListingStockYet implements FindsListingStock
{
    public function of(array $listingIds, ?string $storeId = null): array
    {
        return [];
    }
}

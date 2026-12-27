<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Contracts\Listings\MarksListingsReady;
use App\Modules\Catalog\Domain\Models\VendorListing;

final class MarkListingsReady implements MarksListingsReady
{
    public function priceSet(array $listingIds): void
    {
        $this->mark('price_set_at', $listingIds);
    }

    public function stockCounted(array $listingIds): void
    {
        $this->mark('stock_set_at', $listingIds);
    }

    /**
     * @param  'price_set_at'|'stock_set_at'  $column
     * @param  list<string>  $ids
     */
    private function mark(string $column, array $ids): void
    {
        VendorListing::query()->whereKey($ids)->whereNull($column)->update([$column => now()]);
    }
}

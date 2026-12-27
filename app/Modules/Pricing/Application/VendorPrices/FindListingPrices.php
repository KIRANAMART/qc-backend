<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\VendorPrices;

use App\Modules\Catalog\Contracts\Listings\FindsListingPrices;
use App\Modules\Pricing\Domain\Models\VendorPrice;

/** Prices of vendor listings for the shop pages and the vendor portal (Catalog\Contracts\Listings). */
final class FindListingPrices implements FindsListingPrices
{
    public function of(array $listingIds): array
    {
        return VendorPrice::query()->toBase()->whereIn('listing_id', $listingIds)
            ->pluck('price_paise', 'listing_id')->map(fn (mixed $price): int => (int) $price)->all();
    }
}

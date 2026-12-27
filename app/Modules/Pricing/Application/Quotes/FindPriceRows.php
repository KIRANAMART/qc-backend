<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Quotes;

use App\Modules\Catalog\Contracts\Listings\Offer;
use App\Modules\Pricing\Domain\Models\StorePrice;
use App\Modules\Pricing\Domain\Models\VendorPrice;

/** The saved prices behind offers of one place: when they started, and their MRP. */
final class FindPriceRows
{
    /** @param  list<Offer>  $offers */
    public function __invoke(array $offers): PriceRows
    {
        $own = array_values(array_filter($offers, fn (Offer $offer): bool => $offer->listingId === null));
        $listingIds = array_values(array_filter(array_map(fn (Offer $offer): ?string => $offer->listingId, $offers)));

        return new PriceRows(
            // One place has one store of ours.
            $own === [] ? [] : StorePrice::query()->where('store_id', $own[0]->storeId)
                ->whereIn('pack_size_id', array_map(fn (Offer $offer): string => $offer->packSizeId, $own))->get()->keyBy('pack_size_id')->all(),
            $listingIds === [] ? [] : VendorPrice::query()->whereIn('listing_id', $listingIds)->get()->keyBy('listing_id')->all(),
        );
    }
}

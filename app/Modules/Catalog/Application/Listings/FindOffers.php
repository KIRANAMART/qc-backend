<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Application\StoreGoods\FindOwnOffers;
use App\Modules\Catalog\Contracts\Listings\FindsOffers;
use App\Modules\Catalog\Contracts\Listings\Offer;
use App\Modules\Stores\Contracts\Serviceability\Serviceability;

final class FindOffers implements FindsOffers
{
    public function __construct(
        private readonly LoadCategoryTree $tree,
        private readonly FindOwnOffers $own,
        private readonly FindVendorOffers $vendors,
    ) {}

    public function at(Serviceability $place, ?array $packSizeIds = null): array
    {
        if ($packSizeIds === []) {
            return [];
        }
        $tree = ($this->tree)();

        $offers = [];
        foreach ([...$this->own->at($place, $tree, $packSizeIds), ...$this->vendors->at($place, $tree, $packSizeIds)] as $offer) {
            $offers[$offer->packSizeId][] = $offer;
        }

        return array_map($this->bestFirst(...), $offers);
    }

    /**
     * @param  non-empty-list<Offer>  $offers
     * @return non-empty-list<Offer>
     */
    private function bestFirst(array $offers): array
    {
        $rank = fn (Offer $offer): array => [
            $offer->canSellNow() ? 0 : ($offer->inStock() ? 1 : 2),
            // Our store has no time while it is closed. It is still the fastest when it opens.
            $offer->deliveryMinutes ?? 0,
            $offer->pricePaise,
            // We ourselves before a vendor, then always the same order.
            (string) $offer->listingId,
        ];
        usort($offers, fn (Offer $a, Offer $b): int => $rank($a) <=> $rank($b));

        return $offers;
    }
}

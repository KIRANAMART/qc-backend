<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Quotes;

use App\Modules\Catalog\Contracts\Listings\FindsOffers;
use App\Modules\Stores\Contracts\Serviceability\Serviceability;

/** GET /customer/v1/pricing/prices: what the product cards and the product page show about prices. */
final class ListShopPrices
{
    public function __construct(
        private readonly FindsOffers $offers,
        private readonly FindPriceRows $rows,
        private readonly FindShownMrps $mrps,
        private readonly FindPriorPrices $prior,
    ) {}

    /**
     * @param  list<string>  $packSizeIds
     * @return array<string, non-empty-list<ShopPrice>> pack size id => sellers, the default one first; what is not sold there is left out
     */
    public function __invoke(Serviceability $place, array $packSizeIds): array
    {
        $found = $this->offers->at($place, $packSizeIds);
        $offers = array_merge(...array_values($found));
        $rows = ($this->rows)($offers);
        $mrps = ($this->mrps)($offers, $rows);
        $prior = ($this->prior)($rows);

        $prices = [];
        foreach ($packSizeIds as $id) {
            foreach ($found[$id] ?? [] as $offer) {
                $row = $rows->of($offer);
                // Changed between two reads: rather no comparison than a wrong one.
                $prices[$id][] = new ShopPrice($offer, $mrps->of($offer), $row !== null && $row->price_paise === $offer->pricePaise ? $prior[$row->id] ?? null : null);
            }
        }

        return $prices;
    }
}

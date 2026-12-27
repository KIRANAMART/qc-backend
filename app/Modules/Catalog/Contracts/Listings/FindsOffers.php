<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\Listings;

use App\Modules\Stores\Contracts\Serviceability\Serviceability;

/**
 * Who sells what at a place, for the shop, search, cart and checkout (KAN-372, KAN-85). Only vendors; what we sell
 * ourselves comes from Inventory. Left out: suspended vendors, paused and unfinished listings, and everything our staff
 * took off sale. Ask again at checkout.
 */
interface FindsOffers
{
    /**
     * The first offer of each pack size is the default seller (decision A17): one that can sell now, then the fastest,
     * then the cheapest.
     *
     * @param  list<string>|null  $packSizeIds  null = all
     * @return array<string, non-empty-list<Offer>> pack size id => offers
     */
    public function at(Serviceability $place, ?array $packSizeIds = null): array;
}

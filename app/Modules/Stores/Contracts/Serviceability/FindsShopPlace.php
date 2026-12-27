<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Serviceability;

use App\Support\Geo\GeoPoint;

/**
 * For pages that are never empty (home, category, product, search). Cart and checkout ask ChecksServiceability: they need
 * a place we really deliver to.
 */
interface FindsShopPlace
{
    /** @param  GeoPoint|null  $visitor  null = not known yet, e.g. a first visit or a search engine */
    public function for(?GeoPoint $visitor): ShopPlace;
}

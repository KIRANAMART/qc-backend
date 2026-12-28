<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Alerts;

use App\Modules\Catalog\Contracts\Listings\Offer;
use App\Modules\Stores\Contracts\Serviceability\Serviceability;

/** Where "Notify me" makes sense: at an address that one of our stores serves, while it takes orders. */
final class AlertPlace
{
    /** @return 'no_store'|'store_closed'|null null = fine */
    public static function problem(Serviceability $place): ?string
    {
        return match (true) {
            $place->store === null => 'no_store',
            ! $place->serviceable => 'store_closed',
            default => null,
        };
    }

    /** @param  list<Offer>  $offers  nobody has it, also not a seller that is closed now */
    public static function soldOut(array $offers): bool
    {
        return array_all($offers, fn (Offer $offer): bool => ! $offer->inStock());
    }
}

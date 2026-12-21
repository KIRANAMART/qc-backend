<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Cities;

/** Default until dark stores exist (KAN-260): every city has 0 stores, so no city can go live. */
final class NoStoresYet implements CountsCityStores
{
    public function forCities(array $cityIds): array
    {
        return [];
    }
}

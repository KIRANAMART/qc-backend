<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Cities;

/**
 * Store numbers per city: shown in the list, and the rules "Live needs one ready store" and "the code
 * is locked once a store uses it". Dark stores arrive with KAN-260 (total, open) and KAN-261 (service
 * area, timings); until they bind a real implementation, NoStoresYet is used.
 */
interface CountsCityStores
{
    /**
     * @param  list<string>  $cityIds
     * @return array<string, CityStoreCounts> city id => counts; a city without stores may be left out
     */
    public function forCities(array $cityIds): array;
}

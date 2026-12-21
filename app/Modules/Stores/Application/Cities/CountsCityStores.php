<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Cities;

/**
 * Store numbers per city: shown in the list, and the rules "Live needs one ready store" and "the code
 * is locked once a store uses it".
 */
interface CountsCityStores
{
    /**
     * @param  list<string>  $cityIds
     * @return array<string, CityStoreCounts> city id => counts; a city without stores may be left out
     */
    public function forCities(array $cityIds): array;
}

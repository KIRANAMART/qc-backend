<?php

declare(strict_types=1);

namespace Tests\Fakes;

use App\Modules\Stores\Application\Cities\CityStoreCounts;
use App\Modules\Stores\Application\Cities\CountsCityStores;

/** Store numbers a test sets by hand, to test the city rules without real stores. */
final class FakeCityStores implements CountsCityStores
{
    /** @var array<string, CityStoreCounts> */
    public array $counts = [];

    public function forCities(array $cityIds): array
    {
        return array_intersect_key($this->counts, array_flip($cityIds));
    }
}

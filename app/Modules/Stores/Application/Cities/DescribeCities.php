<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Cities;

use App\Modules\Identity\Contracts\FindsCityHeads;
use App\Modules\Stores\Domain\Models\City;

/** Adds store numbers and city heads to cities, with one lookup each for the whole page. */
final class DescribeCities
{
    public function __construct(
        private readonly CountsCityStores $stores,
        private readonly FindsCityHeads $heads,
    ) {}

    public function one(City $city): CityView
    {
        return $this->many([$city])[0];
    }

    /**
     * @param  list<City>  $cities
     * @return list<CityView>
     */
    public function many(array $cities): array
    {
        $ids = array_map(fn (City $city): string => $city->id, $cities);
        $stores = $this->stores->forCities($ids);
        $heads = $this->heads->forCities($ids);

        return array_map(fn (City $city): CityView => new CityView(
            city: $city,
            stores: $stores[$city->id] ?? new CityStoreCounts,
            heads: $heads[$city->id] ?? [],
        ), $cities);
    }
}

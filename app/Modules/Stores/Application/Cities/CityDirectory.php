<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Cities;

use App\Modules\Stores\Contracts\Cities\CitySummary;
use App\Modules\Stores\Contracts\Cities\FindsCities;
use App\Modules\Stores\Domain\Models\City;
use App\Support\Geo\GeoPoint;

final class CityDirectory implements FindsCities
{
    public function byIds(array $ids): array
    {
        $cities = [];
        foreach (City::query()->whereKey(array_values(array_unique($ids)))->get() as $city) {
            $cities[$city->id] = new CitySummary($city->id, $city->name, $city->state->value, $city->state->gstCode(),
                new GeoPoint($city->latitude, $city->longitude));
        }

        return $cities;
    }
}

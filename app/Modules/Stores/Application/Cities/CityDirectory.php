<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Cities;

use App\Modules\Stores\Contracts\Cities\CitySummary;
use App\Modules\Stores\Contracts\Cities\FindsCities;
use App\Modules\Stores\Domain\Enums\CityStatus;
use App\Modules\Stores\Domain\Models\City;
use App\Support\Geo\GeoPoint;

final class CityDirectory implements FindsCities
{
    public function byIds(array $ids): array
    {
        return $this->summaries(City::query()->whereKey(array_values(array_unique($ids)))->get());
    }

    public function all(): array
    {
        return $this->summaries(City::query()->orderByRaw('lower(name)')->orderBy('id')->get());
    }

    /**
     * @param  iterable<City>  $cities
     * @return array<string, CitySummary>
     */
    private function summaries(iterable $cities): array
    {
        $summaries = [];
        foreach ($cities as $city) {
            $summaries[$city->id] = new CitySummary($city->id, $city->name, $city->state->value, $city->state->gstCode(),
                new GeoPoint($city->latitude, $city->longitude), $city->code, $city->status === CityStatus::Live);
        }

        return $summaries;
    }
}

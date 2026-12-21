<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Admin\Cities;

use App\Modules\Stores\Application\Cities\DescribeCities;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Http\Resources\CityResource;

/**
 * @tags Cities
 */
final class ShowCityController
{
    /**
     * Show a city.
     *
     * 404 when the city is outside your scope. Needs permission stores.cities.view.
     */
    public function __invoke(City $city, DescribeCities $describe): CityResource
    {
        return new CityResource($describe->one($city));
    }
}

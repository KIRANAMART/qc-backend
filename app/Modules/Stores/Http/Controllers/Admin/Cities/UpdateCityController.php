<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Admin\Cities;

use App\Modules\Stores\Application\Cities\DescribeCities;
use App\Modules\Stores\Application\Cities\UpdateCity;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Http\Requests\Admin\Cities\UpdateCityRequest;
use App\Modules\Stores\Http\Resources\CityResource;

/**
 * @tags Cities
 */
final class UpdateCityController
{
    /**
     * Update a city.
     *
     * All fields of the edit form, the status included. 409 CITY_NOT_READY when it can't go live yet,
     * CITY_CODE_LOCKED when stores use the code, CITY_VERSION_CONFLICT when someone else changed the
     * city since you loaded it. Needs permission stores.cities.edit; 404 outside your scope.
     */
    public function __invoke(UpdateCityRequest $request, City $city, UpdateCity $update, DescribeCities $describe): CityResource
    {
        return new CityResource($describe->one($update($city, $request->cityData(), $request->cityStatus(), $request->version())));
    }
}

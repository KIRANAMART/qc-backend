<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Admin\Cities;

use App\Modules\Stores\Application\Cities\CreateCity;
use App\Modules\Stores\Application\Cities\DescribeCities;
use App\Modules\Stores\Http\Requests\Admin\Cities\CreateCityRequest;
use App\Modules\Stores\Http\Resources\CityResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Cities
 */
final class CreateCityController
{
    /**
     * Create a city.
     *
     * It starts as coming_soon. Needs permission stores.cities.create and the "All cities" scope
     * (a city head gets 403).
     *
     * @status 201
     */
    public function __invoke(CreateCityRequest $request, CreateCity $create, DescribeCities $describe): JsonResponse
    {
        return (new CityResource($describe->one($create($request->cityData()))))
            ->response()
            ->setStatusCode(201);
    }
}

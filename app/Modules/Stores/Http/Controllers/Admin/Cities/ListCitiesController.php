<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Admin\Cities;

use App\Modules\Stores\Application\Cities\ListCities;
use App\Modules\Stores\Http\Requests\Admin\Cities\ListCitiesRequest;
use App\Modules\Stores\Http\Resources\CityResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Cities
 */
final class ListCitiesController
{
    /**
     * List cities.
     *
     * Search by name, state or code; filter by status; sort by name (default), status or last change;
     * 20 per page (max 100). Only cities inside your scope. Needs permission stores.cities.view.
     */
    public function __invoke(ListCitiesRequest $request, ListCities $list): AnonymousResourceCollection
    {
        return CityResource::collection($list($request->filters()));
    }
}

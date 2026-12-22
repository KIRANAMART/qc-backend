<?php

declare(strict_types=1);

namespace App\Modules\Stores\Http\Controllers\Vendor;

use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Http\Resources\CityOptionResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Cities
 */
final class ListCitiesController
{
    /**
     * List the cities a shop can register in.
     *
     * Live and coming soon cities, A to Z. No login needed.
     *
     * @unauthenticated
     *
     * @return AnonymousResourceCollection<CityOptionResource>
     */
    public function __invoke(): AnonymousResourceCollection
    {
        return CityOptionResource::collection(City::query()->orderByRaw('lower(name)')->orderBy('id')->get());
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Vendor\Locations;

use App\Modules\Partners\Application\Locations\DescribeLocations;
use App\Modules\Partners\Application\Locations\LocationRules;
use App\Modules\Partners\Application\Locations\LocationView;
use App\Modules\Partners\Http\CurrentVendor;
use App\Modules\Partners\Http\Resources\OwnLocationResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Locations
 */
final class ListLocationsController
{
    /**
     * List your locations.
     *
     * All of them, A to Z, without paging. meta.limit is how many you can have. Needs permission locations.view
     * (owner, manager).
     */
    public function __invoke(CurrentVendor $vendor, DescribeLocations $describe): AnonymousResourceCollection
    {
        return OwnLocationResource::collection($describe->all($vendor->get())->map(
            fn (LocationView $location): OwnLocationResource => new OwnLocationResource($location)))
            ->additional(['meta' => ['limit' => LocationRules::MAX_LOCATIONS]]);
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Vendor\Locations;

use App\Modules\Partners\Application\Locations\DescribeLocations;
use App\Modules\Partners\Application\Locations\UpdateLocation;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Partners\Http\Requests\Vendor\Locations\UpdateLocationRequest;
use App\Modules\Partners\Http\Resources\OwnLocationResource;

/**
 * @tags Locations
 */
final class UpdateLocationController
{
    /**
     * Update a location.
     *
     * The whole form in one save: address, pin, delivery area, hours and closed days. New orders follow it at once,
     * open orders go on. 409 LOCATION_VERSION_CONFLICT when it changed since you loaded it. Needs permission
     * locations.manage (owner); 404 for a location of another vendor.
     */
    public function __invoke(UpdateLocationRequest $request, VendorLocation $vendorLocation, UpdateLocation $update, DescribeLocations $describe): OwnLocationResource
    {
        $update($vendorLocation, $request->location(), $request->version());

        return new OwnLocationResource($describe->one($vendorLocation));
    }
}

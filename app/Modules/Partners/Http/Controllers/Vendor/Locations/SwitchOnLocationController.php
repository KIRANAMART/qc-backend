<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Vendor\Locations;

use App\Modules\Partners\Application\Locations\DescribeLocations;
use App\Modules\Partners\Application\Locations\SwitchLocation;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Partners\Http\Resources\OwnLocationResource;

/**
 * @tags Locations
 */
final class SwitchOnLocationController
{
    /**
     * Start taking orders at a location.
     *
     * Customers in the delivery area can order within the hours. 409 LOCATION_NOT_READY while hours or delivery area are
     * missing, LOCATION_TAKES_NO_ORDERS with stock in our dark stores. Switching on twice is fine. Needs permission
     * locations.switch (owner, manager); 404 for a location of another vendor.
     */
    public function __invoke(VendorLocation $vendorLocation, SwitchLocation $switch, DescribeLocations $describe): OwnLocationResource
    {
        $switch($vendorLocation, on: true);

        return new OwnLocationResource($describe->one($vendorLocation));
    }
}

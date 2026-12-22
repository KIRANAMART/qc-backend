<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Vendor\Locations;

use App\Modules\Partners\Application\Locations\DescribeLocations;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Partners\Http\Resources\OwnLocationResource;

/**
 * @tags Locations
 */
final class ShowLocationController
{
    /**
     * Show one of your locations.
     *
     * 404 for a location of another vendor. Needs permission locations.view (owner, manager).
     */
    public function __invoke(VendorLocation $vendorLocation, DescribeLocations $describe): OwnLocationResource
    {
        return new OwnLocationResource($describe->one($vendorLocation));
    }
}

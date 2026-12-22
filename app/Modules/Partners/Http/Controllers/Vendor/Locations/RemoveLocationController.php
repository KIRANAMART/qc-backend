<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Vendor\Locations;

use App\Modules\Partners\Application\Locations\RemoveLocation;
use App\Modules\Partners\Domain\Models\VendorLocation;
use Illuminate\Http\Response;

/**
 * @tags Locations
 */
final class RemoveLocationController
{
    /**
     * Remove a location.
     *
     * 409 LOCATION_SWITCHED_ON while it takes orders, LOCATION_HAS_OPEN_ORDERS (with open_orders) until the last order
     * is finished. Needs permission locations.manage (owner); 404 for a location of another vendor.
     */
    public function __invoke(VendorLocation $vendorLocation, RemoveLocation $remove): Response
    {
        $remove($vendorLocation);

        return response()->noContent();
    }
}

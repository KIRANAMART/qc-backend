<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Admin\Vendors;

use App\Modules\Partners\Application\Vendors\ListVendorLocations;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Partners\Http\Resources\VendorLocationResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Vendors
 */
final class ListVendorLocationsController
{
    /**
     * List the locations and delivery areas of a vendor.
     *
     * All of them, A to Z, without paging. Read only: the vendor changes them in the vendor portal. Needs
     * permission partners.vendor-locations.view; 404 outside your scope.
     */
    public function __invoke(Vendor $vendor, ListVendorLocations $list): AnonymousResourceCollection
    {
        $takesOrders = $vendor->delivery_mode->usesOwnLocations();

        return VendorLocationResource::collection($list($vendor)->toBase()->map(
            fn (VendorLocation $location): VendorLocationResource => new VendorLocationResource($location, $takesOrders)));
    }
}

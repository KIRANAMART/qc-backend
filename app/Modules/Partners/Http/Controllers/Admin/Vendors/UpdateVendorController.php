<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Admin\Vendors;

use App\Modules\Partners\Application\Vendors\DescribeVendor;
use App\Modules\Partners\Application\Vendors\UpdateVendor;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Http\Requests\Admin\Vendors\UpdateVendorRequest;
use App\Modules\Partners\Http\Resources\VendorResource;

/**
 * @tags Vendors
 */
final class UpdateVendorController
{
    /**
     * Update a vendor.
     *
     * All fields of the edit form; everything else was checked with documents and can't change here. The owner
     * gets an SMS and email when delivery_mode changes. 409 VENDOR_HAS_OPEN_ORDERS when delivery_mode changes
     * while orders are open, VENDOR_VERSION_CONFLICT when someone else changed the vendor. Needs permission
     * partners.vendors.edit; 404 outside your scope.
     */
    public function __invoke(UpdateVendorRequest $request, Vendor $vendor, UpdateVendor $update, DescribeVendor $describe): VendorResource
    {
        return new VendorResource($describe($update($vendor, $request->vendorData(), $request->version())));
    }
}

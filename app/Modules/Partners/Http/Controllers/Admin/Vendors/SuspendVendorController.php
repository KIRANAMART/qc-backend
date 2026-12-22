<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Admin\Vendors;

use App\Modules\Partners\Application\Vendors\DescribeVendor;
use App\Modules\Partners\Application\Vendors\SuspendVendor;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Http\Requests\Admin\Vendors\SuspendVendorRequest;
use App\Modules\Partners\Http\Resources\VendorResource;

/**
 * @tags Vendors
 */
final class SuspendVendorController
{
    /**
     * Suspend a vendor.
     *
     * At once: all its staff are signed out and can't sign in. Orders already placed are not cancelled
     * (open_orders). The owner gets an SMS and email with the reason, never the note. 409
     * VENDOR_ALREADY_SUSPENDED when someone was first. Needs permission partners.vendors.approve; 404 outside
     * your scope.
     */
    public function __invoke(SuspendVendorRequest $request, Vendor $vendor, SuspendVendor $suspend, DescribeVendor $describe): VendorResource
    {
        return new VendorResource($describe($suspend($vendor, $request->reason(), $request->note())));
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Admin\Vendors;

use App\Modules\Partners\Application\Vendors\DescribeVendor;
use App\Modules\Partners\Application\Vendors\ReactivateVendor;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Http\Requests\Admin\Vendors\ReactivateVendorRequest;
use App\Modules\Partners\Http\Resources\VendorResource;

/**
 * @tags Vendors
 */
final class ReactivateVendorController
{
    /**
     * Reactivate a vendor.
     *
     * Its staff can sign in again with their old passwords; locations come back as they were. The owner gets an
     * SMS and email. An ended licence does not block it: check licence_ends_on. 409 VENDOR_NOT_SUSPENDED when
     * it is active. Needs permission partners.vendors.approve; 404 outside your scope.
     */
    public function __invoke(ReactivateVendorRequest $request, Vendor $vendor, ReactivateVendor $reactivate, DescribeVendor $describe): VendorResource
    {
        return new VendorResource($describe($reactivate($vendor, $request->note())));
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Admin\Vendors;

use App\Modules\Partners\Application\Vendors\ShowVendor;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Http\Resources\VendorResource;

/**
 * @tags Vendors
 */
final class ShowVendorController
{
    /**
     * Show a vendor.
     *
     * Tax, licence, bank and owner details are masked without partners.onboarding.approve (private_masked); with
     * it, each call is written to the audit log. Needs permission partners.vendors.view; 404 outside your scope.
     */
    public function __invoke(Vendor $vendor, ShowVendor $show): VendorResource
    {
        return new VendorResource($show($vendor));
    }
}

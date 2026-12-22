<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Admin\Vendors;

use App\Modules\Partners\Application\Vendors\DescribeVendor;
use App\Modules\Partners\Application\Vendors\InviteOwnerAgain;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Http\Resources\VendorResource;

/**
 * @tags Vendors
 */
final class ResendOwnerInviteController
{
    /**
     * Send the owner a new link.
     *
     * SMS and email with a new set-password link (48 h, single use); the link before stops working. Only for an
     * owner who never set a password, else 409 VENDOR_OWNER_NOT_INVITED. 409 VENDOR_SUSPENDED while the vendor
     * is suspended. Needs permission partners.vendors.edit; 404 outside your scope.
     */
    public function __invoke(Vendor $vendor, InviteOwnerAgain $invite, DescribeVendor $describe): VendorResource
    {
        return new VendorResource($describe($invite($vendor)));
    }
}

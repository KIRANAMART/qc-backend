<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Vendor\Staff;

use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Identity\Http\Resources\VendorStaffResource;

/**
 * @tags Staff
 */
final class ShowVendorStaffController
{
    /**
     * Show a staff member.
     *
     * 404 for anyone outside your store. Needs permission staff.view.
     */
    public function __invoke(VendorUser $vendorUser): VendorStaffResource
    {
        return new VendorStaffResource($vendorUser);
    }
}

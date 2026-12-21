<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Vendor\Staff;

use App\Modules\Identity\Application\VendorStaff\UpdateVendorStaff;
use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Identity\Http\Requests\Vendor\Staff\UpdateVendorStaffRequest;
use App\Modules\Identity\Http\Resources\VendorStaffResource;

/**
 * @tags Staff
 */
final class UpdateVendorStaffController
{
    /**
     * Update a staff member.
     *
     * Name, mobile, email and role (manager or packer). The owner account is changed through support
     * (409 VENDOR_OWNER_PROTECTED). Owner only (permission staff.manage).
     */
    public function __invoke(UpdateVendorStaffRequest $request, VendorUser $vendorUser, UpdateVendorStaff $update): VendorStaffResource
    {
        /** @var VendorUser $owner */
        $owner = $request->user('vendor');

        return new VendorStaffResource($update($owner, $vendorUser, $request->staffData()));
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Vendor\Staff;

use App\Modules\Identity\Application\VendorStaff\DeactivateVendorStaff;
use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Identity\Http\Requests\Vendor\Staff\DeactivateVendorStaffRequest;
use App\Modules\Identity\Http\Resources\VendorStaffResource;

/**
 * @tags Staff
 */
final class DeactivateVendorStaffController
{
    /**
     * Deactivate a staff member.
     *
     * Blocks sign-in and signs them out on every device. A reason is required. The owner can't be
     * deactivated (409 VENDOR_OWNER_PROTECTED). Owner only (permission staff.manage).
     */
    public function __invoke(DeactivateVendorStaffRequest $request, VendorUser $vendorUser, DeactivateVendorStaff $deactivate): VendorStaffResource
    {
        /** @var VendorUser $owner */
        $owner = $request->user('vendor');

        return new VendorStaffResource($deactivate($owner, $vendorUser, trim((string) $request->validated('reason'))));
    }
}

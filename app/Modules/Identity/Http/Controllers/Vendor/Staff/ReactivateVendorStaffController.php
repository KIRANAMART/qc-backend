<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Vendor\Staff;

use App\Modules\Identity\Application\VendorStaff\ReactivateVendorStaff;
use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Identity\Http\Resources\VendorStaffResource;
use Illuminate\Http\Request;

/**
 * @tags Staff
 */
final class ReactivateVendorStaffController
{
    /**
     * Reactivate a staff member.
     *
     * Lets a deactivated staff member sign in again; someone who never set a password gets a new SMS invite.
     * Owner only (permission staff.manage).
     */
    public function __invoke(Request $request, VendorUser $vendorUser, ReactivateVendorStaff $reactivate): VendorStaffResource
    {
        /** @var VendorUser $owner */
        $owner = $request->user('vendor');

        return new VendorStaffResource($reactivate($owner, $vendorUser));
    }
}

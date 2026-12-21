<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Vendor\Staff;

use App\Modules\Identity\Application\VendorStaff\CreateVendorStaff;
use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Identity\Http\Requests\Vendor\Staff\CreateVendorStaffRequest;
use App\Modules\Identity\Http\Resources\VendorStaffResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Staff
 */
final class CreateVendorStaffController
{
    /**
     * Add a staff member.
     *
     * Adds a manager or packer to your store. They start as "invited" and get an SMS with a set-password
     * link (48 hours, single use). At most 20 active staff per store (409 VENDOR_STAFF_LIMIT_REACHED).
     * Owner only (permission staff.manage).
     *
     * @status 201
     */
    public function __invoke(CreateVendorStaffRequest $request, CreateVendorStaff $create): JsonResponse
    {
        /** @var VendorUser $owner */
        $owner = $request->user('vendor');

        return (new VendorStaffResource($create($owner, $request->staffData())))
            ->response()
            ->setStatusCode(201);
    }
}

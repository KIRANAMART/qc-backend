<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Vendor\Staff;

use App\Modules\Identity\Application\VendorStaff\ListVendorStaff;
use App\Modules\Identity\Domain\Enums\VendorRole;
use App\Modules\Identity\Domain\Enums\VendorUserStatus;
use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Identity\Http\Requests\Vendor\Staff\ListVendorStaffRequest;
use App\Modules\Identity\Http\Resources\VendorStaffResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * @tags Staff
 */
final class ListVendorStaffController
{
    /**
     * List staff.
     *
     * Staff of your own store only. Search by name, mobile or email; filter by role or status; owner first,
     * then newest first, 20 per page (max 100). Needs permission staff.view (owner, manager).
     */
    public function __invoke(ListVendorStaffRequest $request, ListVendorStaff $list): AnonymousResourceCollection
    {
        /** @var VendorUser $viewer */
        $viewer = $request->user('vendor');
        $status = $request->validated('status');
        $role = $request->validated('role');
        $search = $request->validated('search');

        return VendorStaffResource::collection($list(
            vendorId: $viewer->vendor_id,
            search: is_string($search) ? $search : null,
            status: is_string($status) ? VendorUserStatus::from($status) : null,
            role: is_string($role) ? VendorRole::from($role) : null,
            perPage: (int) ($request->validated('per_page') ?? 20),
        ));
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Vendor\Profile;

use App\Modules\Partners\Application\Profile\DescribeOwnProfile;
use App\Modules\Partners\Application\Profile\UpdateOwnProfile;
use App\Modules\Partners\Http\CurrentVendor;
use App\Modules\Partners\Http\Requests\Vendor\Profile\UpdateOwnProfileRequest;
use App\Modules\Partners\Http\Resources\OwnProfileResource;

/**
 * @tags Business profile
 */
final class UpdateOwnProfileController
{
    /**
     * Update your shop name, phone and email.
     *
     * Everything else was checked with documents, or our staff change it. 409 VENDOR_VERSION_CONFLICT when someone
     * changed the vendor since you loaded it. Needs permission profile.manage (owner).
     */
    public function __invoke(UpdateOwnProfileRequest $request, CurrentVendor $current, UpdateOwnProfile $update, DescribeOwnProfile $describe): OwnProfileResource
    {
        $vendor = $current->get();
        $update($vendor, $request->profile(), $request->version());

        return new OwnProfileResource($describe($vendor));
    }
}

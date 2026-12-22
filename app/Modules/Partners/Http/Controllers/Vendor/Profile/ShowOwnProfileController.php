<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Vendor\Profile;

use App\Modules\Partners\Application\Profile\DescribeOwnProfile;
use App\Modules\Partners\Http\CurrentVendor;
use App\Modules\Partners\Http\Resources\OwnProfileResource;

/**
 * @tags Business profile
 */
final class ShowOwnProfileController
{
    /**
     * Show your business profile.
     *
     * Shop, business, licences and setup steps. The owner also gets the owner and bank details; the account number
     * is always masked. Needs permission profile.view (owner, manager).
     */
    public function __invoke(CurrentVendor $vendor, DescribeOwnProfile $describe): OwnProfileResource
    {
        return new OwnProfileResource($describe($vendor->get()));
    }
}

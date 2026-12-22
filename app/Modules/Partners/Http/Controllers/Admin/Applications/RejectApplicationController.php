<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Admin\Applications;

use App\Modules\Partners\Application\Applications\DescribeApplication;
use App\Modules\Partners\Application\Applications\RejectApplication;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Http\Requests\Admin\Applications\RejectApplicationRequest;
use App\Modules\Partners\Http\Resources\VendorApplicationResource;

/**
 * @tags Vendor applications
 */
final class RejectApplicationController
{
    /**
     * Reject a vendor application.
     *
     * Final, but the business may apply again. The vendor gets an SMS and email with the reason; the note is for
     * staff only. 409 VENDOR_APPLICATION_ALREADY_DECIDED when someone was first. Needs permission
     * partners.onboarding.approve.
     */
    public function __invoke(RejectApplicationRequest $request, VendorApplication $vendorApplication, RejectApplication $reject, DescribeApplication $describe): VendorApplicationResource
    {
        return new VendorApplicationResource($describe($reject($vendorApplication, $request->submitCount(), $request->reason(), $request->note())));
    }
}

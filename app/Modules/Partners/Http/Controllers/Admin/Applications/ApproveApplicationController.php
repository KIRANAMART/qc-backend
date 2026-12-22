<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Admin\Applications;

use App\Modules\Partners\Application\Applications\ApproveApplication;
use App\Modules\Partners\Application\Applications\DescribeApplication;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Http\Requests\Admin\Applications\ApproveApplicationRequest;
use App\Modules\Partners\Http\Resources\VendorApplicationResource;

/**
 * @tags Vendor applications
 */
final class ApproveApplicationController
{
    /**
     * Approve a vendor application.
     *
     * Creates the vendor and its owner login exactly once and sends the owner a link to set a password (SMS and
     * email, 48 hours). Final. 409 VENDOR_APPLICATION_DOCUMENTS_NOT_OK until every file is ok,
     * VENDOR_TAX_ID_IN_USE, VENDOR_LOGIN_PHONE_TAKEN or VENDOR_LOGIN_EMAIL_TAKEN when another vendor has them,
     * VENDOR_APPLICATION_ALREADY_DECIDED when someone was first. Needs permission
     * partners.onboarding.approve.
     */
    public function __invoke(ApproveApplicationRequest $request, VendorApplication $vendorApplication, ApproveApplication $approve, DescribeApplication $describe): VendorApplicationResource
    {
        return new VendorApplicationResource($describe($approve($vendorApplication, $request->submitCount())));
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Admin\Applications;

use App\Modules\Partners\Application\Applications\ShowApplication;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Http\Resources\VendorApplicationResource;

/**
 * @tags Vendor applications
 */
final class ShowApplicationController
{
    /**
     * Show a vendor application.
     *
     * Tax, licence, bank and contact details are masked for staff who can't decide (private_masked). Each
     * call is written to the audit log. 404 for a draft and outside your scope. Needs permission
     * partners.onboarding.view.
     */
    public function __invoke(VendorApplication $vendorApplication, ShowApplication $show): VendorApplicationResource
    {
        return new VendorApplicationResource($show($vendorApplication));
    }
}

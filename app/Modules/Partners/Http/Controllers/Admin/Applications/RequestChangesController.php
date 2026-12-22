<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Admin\Applications;

use App\Modules\Partners\Application\Applications\DescribeApplication;
use App\Modules\Partners\Application\Applications\RequestChanges;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Http\Requests\Admin\Applications\RequestChangesRequest;
use App\Modules\Partners\Http\Resources\VendorApplicationResource;

/**
 * @tags Vendor applications
 */
final class RequestChangesController
{
    /**
     * Ask the vendor for changes.
     *
     * One reason per item; the vendor sees reason and message word for word, and gets an SMS and email. Files in
     * the list become needs_change, and every file marked needs_change must be in it. 409 when someone
     * decided first or the vendor sent it again. Needs permission partners.onboarding.approve.
     */
    public function __invoke(RequestChangesRequest $request, VendorApplication $vendorApplication, RequestChanges $requestChanges, DescribeApplication $describe): VendorApplicationResource
    {
        return new VendorApplicationResource($describe($requestChanges($vendorApplication, $request->submitCount(), $request->changes())));
    }
}

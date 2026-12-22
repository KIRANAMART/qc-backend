<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Admin\Applications;

use App\Modules\Partners\Application\Applications\DescribeApplication;
use App\Modules\Partners\Application\Applications\MarkDocument;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Domain\Models\VendorApplicationDocument;
use App\Modules\Partners\Http\Requests\Admin\Applications\MarkDocumentRequest;
use App\Modules\Partners\Http\Resources\VendorApplicationResource;

/**
 * @tags Vendor applications
 */
final class MarkDocumentController
{
    /**
     * Mark a file of a vendor application.
     *
     * ok, needs_change, or back to to_check. Saved at once with your name. 409 when the application does not
     * wait for a decision any more; 404 when the vendor replaced the file. Needs permission
     * partners.onboarding.approve.
     */
    public function __invoke(MarkDocumentRequest $request, VendorApplication $vendorApplication, VendorApplicationDocument $document, MarkDocument $mark, DescribeApplication $describe): VendorApplicationResource
    {
        return new VendorApplicationResource($describe($mark($vendorApplication, $document, $request->mark())));
    }
}

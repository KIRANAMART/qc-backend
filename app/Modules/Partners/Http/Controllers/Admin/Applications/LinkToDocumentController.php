<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Admin\Applications;

use App\Modules\Partners\Application\Documents\OpenDocumentAsStaff;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Domain\Models\VendorApplicationDocument;
use App\Modules\Partners\Http\Resources\ViewLinkResource;

/**
 * @tags Vendor applications
 */
final class LinkToDocumentController
{
    /**
     * Get a link to view a file of a vendor application.
     *
     * Works for 5 minutes. Each call is written to the audit log. 404 when the vendor replaced the file. Needs
     * permission partners.onboarding.approve: the files show the numbers that are masked for everyone else.
     */
    public function __invoke(VendorApplication $vendorApplication, VendorApplicationDocument $document, OpenDocumentAsStaff $open): ViewLinkResource
    {
        return new ViewLinkResource($open($vendorApplication, $document));
    }
}

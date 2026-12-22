<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Partners\Domain\Models\Vendor;

/** GET /admin/v1/partners/vendors/{id}. Written to the audit log when full private details are shown. */
final class ShowVendor
{
    public function __construct(
        private readonly DescribeVendor $describe,
        private readonly VendorAudit $audit,
    ) {}

    public function __invoke(Vendor $vendor): VendorDetail
    {
        $detail = ($this->describe)($vendor);

        if ($detail->showPrivate) {
            $this->audit->record('viewed', $vendor);
        }

        return $detail;
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Applications;

use App\Modules\Partners\Domain\Models\VendorApplication;

/** GET /admin/v1/partners/applications/{id}. Opening the page is written to the audit log (private data). */
final class ShowApplication
{
    public function __construct(
        private readonly DescribeApplication $describe,
        private readonly ApplicationAudit $audit,
    ) {}

    public function __invoke(VendorApplication $application): ApplicationDetail
    {
        $this->audit->record('viewed', $application);

        return ($this->describe)($application);
    }
}

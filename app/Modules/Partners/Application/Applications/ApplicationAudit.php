<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Applications;

use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Partners\Domain\Models\VendorApplication;

/**
 * Audit entries of an application. They carry the city, so its city head may read them, and never
 * contain tax, licence or bank numbers.
 */
final class ApplicationAudit
{
    public function __construct(private readonly RecordAudit $audit) {}

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function record(string $action, VendorApplication $application, array $before = [], array $after = [], ?string $reason = null): void
    {
        $this->audit->record('partners', "vendor_application.{$action}", 'vendor_application', $application->id,
            before: $before, after: $after, reason: $reason, cityId: $application->city_id);
    }
}

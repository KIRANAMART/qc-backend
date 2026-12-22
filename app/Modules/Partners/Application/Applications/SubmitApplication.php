<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Applications;

use App\Modules\Partners\Domain\Enums\DocumentMark;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;
use App\Modules\Partners\Domain\Models\VendorApplication;
use Illuminate\Support\Facades\DB;

/**
 * The vendor sends the application, the first time or again after changes. The first time it gets its
 * number (VA-000131). A file staff asked about must be checked again; files marked OK stay OK.
 * Registration\SendApplication checks first that nothing is missing.
 */
final class SubmitApplication
{
    public function __construct(
        private readonly ApplicationFlow $flow,
        private readonly ApplicationAudit $audit,
    ) {}

    public function __invoke(VendorApplication $application): VendorApplication
    {
        return DB::transaction(function () use ($application): VendorApplication {
            $locked = $this->flow->lock($application, VendorApplicationStatus::Submitted);
            $before = $locked->status;

            $locked->number ??= (int) DB::scalar("select nextval('partners.vendor_application_number')");
            $locked->submit_count++;
            $locked->submitted_at = now();
            $this->flow->move($locked, VendorApplicationStatus::Submitted);

            foreach ($locked->documents as $document) {
                if ($document->mark === DocumentMark::NeedsChange) {
                    $document->markAs(DocumentMark::ToCheck, null, null);
                }
            }

            $this->audit->record('submitted', $locked, ['status' => $before->value], [
                'status' => $locked->status->value, 'number' => $locked->displayNumber(), 'submit_count' => $locked->submit_count,
            ]);

            return $locked;
        });
    }
}

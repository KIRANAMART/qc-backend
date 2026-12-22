<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Applications;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Partners\Domain\Enums\DocumentMark;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Modules\Partners\Domain\Models\VendorApplicationDocument;
use Illuminate\Support\Facades\DB;

/**
 * PATCH /admin/v1/partners/applications/{id}/documents/{document}: OK, Needs change or back to To check.
 * Only while the application waits for a decision. Takes the same lock as a decision, so nobody approves
 * while a file turns to Needs change.
 */
final class MarkDocument
{
    public function __construct(
        private readonly CurrentStaffMember $staff,
        private readonly ApplicationAudit $audit,
    ) {}

    public function __invoke(VendorApplication $application, VendorApplicationDocument $document, DocumentMark $mark): VendorApplication
    {
        return DB::transaction(function () use ($application, $document, $mark): VendorApplication {
            $locked = VendorApplication::query()->lockForUpdate()->findOrFail($application->id);
            if ($locked->status !== VendorApplicationStatus::Submitted) {
                throw ApplicationException::notPossible($locked->status, $locked->latestEvent?->by_name);
            }

            // Read again behind the lock: the vendor may have replaced the file meanwhile (then 404).
            $document = $locked->documents()->findOrFail($document->id);
            $before = $document->mark;

            if ($before !== $mark) {
                $document->markAs($mark, $this->staff->id(), $this->staff->name());
                $this->audit->record('document_marked', $locked,
                    [$document->type->value => $before->value], [$document->type->value => $mark->value]);
            }

            return $locked;
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Applications;

use App\Modules\Identity\Contracts\CreatesVendorOwner;
use App\Modules\Partners\Application\Vendors\CreateVendorFromApplication;
use App\Modules\Partners\Contracts\Events\VendorApproved;
use App\Modules\Partners\Domain\Enums\VendorApplicationStatus;
use App\Modules\Partners\Domain\Models\VendorApplication;
use App\Support\Outbox\RecordOutboxEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * POST /admin/v1/partners/applications/{id}/approve: vendor, owner login, history, audit and event in one
 * transaction, so all of it happens exactly once or not at all. A second approve finds the application
 * approved and gets a 409; the unique indexes on partners.vendors are the last guard.
 */
final class ApproveApplication
{
    public function __construct(
        private readonly ApplicationFlow $flow,
        private readonly TaxIdUse $taxIds,
        private readonly CreateVendorFromApplication $createVendor,
        private readonly CreatesVendorOwner $createOwner,
        private readonly ApplicationAudit $audit,
        private readonly RecordOutboxEvent $event,
    ) {}

    public function __invoke(VendorApplication $application, int $submitCount): VendorApplication
    {
        try {
            return DB::transaction(fn (): VendorApplication => $this->approve($application, $submitCount));
        } catch (UniqueConstraintViolationException) {
            // Two applications with the same GSTIN or PAN were approved at the same moment.
            throw ApplicationException::taxIdInUse();
        }
    }

    private function approve(VendorApplication $application, int $submitCount): VendorApplication
    {
        $locked = $this->flow->lock($application, VendorApplicationStatus::Approved, $submitCount);

        if (! $locked->allDocumentsOk()) {
            throw ApplicationException::documentsNotOk($locked->documentsOk(), count($locked->requiredDocuments()));
        }
        if ($this->taxIds->byAnotherVendor($locked)) {
            throw ApplicationException::taxIdInUse();
        }

        $event = $this->flow->move($locked, VendorApplicationStatus::Approved);
        $vendor = ($this->createVendor)($locked, $event);
        // Sends the "you are approved, set your password" SMS and email after the commit.
        $ownerId = $this->createOwner->create($vendor->id, $vendor->contact_name, $vendor->contact_phone, $vendor->contact_email);

        $this->audit->record('approved', $locked, ['status' => VendorApplicationStatus::Submitted->value],
            ['status' => $locked->status->value, 'vendor_id' => $vendor->id]);
        $this->event->handle(new VendorApproved(
            vendorId: $vendor->id,
            applicationId: $locked->id,
            ownerUserId: $ownerId,
            cityId: $vendor->city_id,
            deliveryMode: $vendor->delivery_mode->value,
            approvedAt: $vendor->approved_at->toIso8601String(),
        ));

        return $locked;
    }
}

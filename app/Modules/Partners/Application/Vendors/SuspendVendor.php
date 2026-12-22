<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Identity\Contracts\EndsVendorSessions;
use App\Modules\Partners\Contracts\Events\VendorSuspended;
use App\Modules\Partners\Domain\Enums\SuspendReason;
use App\Modules\Partners\Domain\Enums\VendorEventType;
use App\Modules\Partners\Domain\Enums\VendorStatus;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Support\Outbox\RecordOutboxEvent;
use Illuminate\Support\Facades\DB;

/**
 * POST /admin/v1/partners/vendors/{id}/suspend: signs out and blocks all vendor staff (VendorPortalAccess) and tells
 * the other modules to hide the vendor. Orders already placed are not cancelled. The version stays: an open
 * edit form is not outdated.
 */
final class SuspendVendor
{
    public function __construct(
        private readonly EndsVendorSessions $sessions,
        private readonly RecordVendorEvent $event,
        private readonly VendorAudit $audit,
        private readonly RecordOutboxEvent $outbox,
        private readonly TellVendorOwner $tell,
    ) {}

    public function __invoke(Vendor $vendor, SuspendReason $reason, ?string $note): Vendor
    {
        return DB::transaction(function () use ($vendor, $reason, $note): Vendor {
            // Two people at the same moment: the second waits here and then gets a 409.
            $vendor = Vendor::query()->lockForUpdate()->findOrFail($vendor->id);

            if ($vendor->status === VendorStatus::Suspended) {
                throw VendorException::alreadySuspended($vendor->latestSuspension?->by_name);
            }

            $vendor->status = VendorStatus::Suspended;
            $vendor->save();
            $this->sessions->endAll($vendor->id);

            $event = ($this->event)($vendor, VendorEventType::Suspended, reason: $reason, note: $note);
            $this->audit->record('suspended', $vendor, ['status' => VendorStatus::Active->value],
                ['status' => VendorStatus::Suspended->value, 'note' => $note], $reason->label());
            $this->outbox->handle(new VendorSuspended($vendor->id, $vendor->city_id, $reason->value, $event->happened_at->toIso8601String()));
            $this->tell->suspended($vendor, $reason);

            return $vendor;
        });
    }
}

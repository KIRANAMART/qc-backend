<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Partners\Contracts\Events\VendorReactivated;
use App\Modules\Partners\Domain\Enums\VendorEventType;
use App\Modules\Partners\Domain\Enums\VendorStatus;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Support\Outbox\RecordOutboxEvent;
use Illuminate\Support\Facades\DB;

/**
 * POST /admin/v1/partners/vendors/{id}/reactivate: logins, products and location switches come back as they were.
 * An ended licence does not stop it; the admin web warns.
 */
final class ReactivateVendor
{
    public function __construct(
        private readonly RecordVendorEvent $event,
        private readonly VendorAudit $audit,
        private readonly RecordOutboxEvent $outbox,
        private readonly TellVendorOwner $tell,
    ) {}

    public function __invoke(Vendor $vendor, ?string $note): Vendor
    {
        return DB::transaction(function () use ($vendor, $note): Vendor {
            $vendor = Vendor::query()->lockForUpdate()->findOrFail($vendor->id);

            if ($vendor->status !== VendorStatus::Suspended) {
                throw VendorException::notSuspended($vendor->events()->where('type', VendorEventType::Reactivated)->first()?->by_name);
            }

            $vendor->status = VendorStatus::Active;
            $vendor->save();

            $event = ($this->event)($vendor, VendorEventType::Reactivated, note: $note);
            $this->audit->record('reactivated', $vendor, ['status' => VendorStatus::Suspended->value],
                ['status' => VendorStatus::Active->value, 'note' => $note]);
            $this->outbox->handle(new VendorReactivated($vendor->id, $vendor->city_id, $event->happened_at->toIso8601String()));
            $this->tell->reactivated($vendor);

            return $vendor;
        });
    }
}

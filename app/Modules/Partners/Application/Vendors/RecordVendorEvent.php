<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Partners\Domain\Enums\SuspendReason;
use App\Modules\Partners\Domain\Enums\VendorEventType;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorEvent;

/** A line of the vendor's History card, by the signed-in staff member or vendor user. */
final class RecordVendorEvent
{
    public function __construct(
        private readonly CurrentStaffMember $staff,
        private readonly CurrentVendorUser $vendorUser,
    ) {}

    /** @param  list<string>|null  $changedFields */
    public function __invoke(Vendor $vendor, VendorEventType $type, ?array $changedFields = null, ?SuspendReason $reason = null, ?string $note = null, ?string $locationName = null): VendorEvent
    {
        return VendorEvent::query()->create([
            'vendor_id' => $vendor->id,
            'type' => $type,
            'changed_fields' => $changedFields,
            'location_name' => $locationName,
            'reason' => $reason,
            'note' => $note,
            'staff_id' => $this->staff->id(),
            'by_name' => $this->staff->name() ?? $this->vendorUser->name(),
            'happened_at' => now(),
        ]);
    }
}

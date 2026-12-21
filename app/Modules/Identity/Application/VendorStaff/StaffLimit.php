<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorStaff;

use App\Modules\Identity\Domain\Enums\VendorUserStatus;
use App\Modules\Identity\Domain\Models\VendorUser;

/** At most 20 invited + active users per vendor, owner included (IAM-W6). Call inside the transaction. */
final class StaffLimit
{
    public function ensureRoomFor(string $vendorId): void
    {
        $max = (int) config('identity.vendor.max_active_staff');

        // Lock the vendor's owner row so two parallel adds can't both pass the count.
        VendorUser::query()->where('vendor_id', $vendorId)->where('role', 'owner')->lockForUpdate()->first();

        $count = VendorUser::query()
            ->where('vendor_id', $vendorId)
            ->whereIn('status', [VendorUserStatus::Invited->value, VendorUserStatus::Active->value])
            ->count();

        if ($count >= $max) {
            throw VendorStaffException::limitReached($max);
        }
    }
}

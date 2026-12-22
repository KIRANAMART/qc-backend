<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Identity\Contracts\ChecksVendorStatus;
use App\Modules\Partners\Domain\Enums\VendorStatus;
use App\Modules\Partners\Domain\Models\Vendor;

/**
 * Blocks the people of a suspended vendor. An id without a vendor row is not blocked: only the local and
 * dev command identity:create-vendor-owner makes such logins, and vendors are never deleted.
 */
final class VendorPortalAccess implements ChecksVendorStatus
{
    public function isActive(string $vendorId): bool
    {
        return ! Vendor::query()->whereKey($vendorId)->where('status', VendorStatus::Suspended)->exists();
    }
}

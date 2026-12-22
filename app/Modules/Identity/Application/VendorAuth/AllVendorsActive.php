<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorAuth;

use App\Modules\Identity\Contracts\ChecksVendorStatus;

/** Used only when no module binds ChecksVendorStatus: every vendor counts as active. */
final class AllVendorsActive implements ChecksVendorStatus
{
    public function isActive(string $vendorId): bool
    {
        return true;
    }
}

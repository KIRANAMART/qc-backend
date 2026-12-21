<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorAuth;

/** Default until the VND module (vendor onboarding) exists: every vendor counts as active. */
final class AllVendorsActive implements ChecksVendorStatus
{
    public function isActive(string $vendorId): bool
    {
        return true;
    }
}

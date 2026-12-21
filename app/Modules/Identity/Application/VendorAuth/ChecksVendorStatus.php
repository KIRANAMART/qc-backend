<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorAuth;

/**
 * Is the vendor allowed to use the portal? A suspended vendor blocks every one of its users (IAM-W6).
 * The vendor itself lives in the VND module; until VND-B binds its implementation, AllVendorsActive is used.
 */
interface ChecksVendorStatus
{
    public function isActive(string $vendorId): bool;
}

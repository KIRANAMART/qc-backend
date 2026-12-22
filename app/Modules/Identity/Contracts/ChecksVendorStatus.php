<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

/**
 * May the people of this vendor use the portal? A suspended vendor blocks every one of its users (IAM-W6).
 * Asked on login, refresh and every request with a vendor token. The Partners module answers (KAN-315).
 */
interface ChecksVendorStatus
{
    public function isActive(string $vendorId): bool;
}

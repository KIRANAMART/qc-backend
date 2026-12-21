<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorAuth;

/**
 * A record owned by one vendor (vendor staff now; vendor orders, stock and payouts later).
 * Route middleware "vendor.permission" answers 404 when a bound route parameter that implements this
 * belongs to another vendor, so one vendor can never read or change another vendor's data (IDOR).
 * Lists filter by the signed-in user's vendor_id in their query.
 */
interface BelongsToVendor
{
    public function vendorId(): string;
}

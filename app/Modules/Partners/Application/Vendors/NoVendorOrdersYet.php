<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Partners\Contracts\CountsOpenVendorOrders;

/** Until the Orders module exists. */
final class NoVendorOrdersYet implements CountsOpenVendorOrders
{
    public function forVendor(string $vendorId): int
    {
        return 0;
    }

    public function byLocation(string $vendorId): array
    {
        return [];
    }
}

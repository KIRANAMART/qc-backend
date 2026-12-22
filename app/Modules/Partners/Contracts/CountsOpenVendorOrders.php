<?php

declare(strict_types=1);

namespace App\Modules\Partners\Contracts;

/**
 * Orders of a vendor that are placed and not finished or cancelled yet (KAN-315). They matter when staff
 * suspend a vendor or change how it delivers. The Orders module binds the real count; until it exists
 * there are no orders, so the answer is 0 (NoVendorOrdersYet).
 */
interface CountsOpenVendorOrders
{
    public function forVendor(string $vendorId): int;
}

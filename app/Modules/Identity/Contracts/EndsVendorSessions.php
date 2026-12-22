<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

/** Signs out everyone of a vendor on every device (KAN-315: the vendor was suspended). */
interface EndsVendorSessions
{
    /** Call it inside the transaction that blocks the vendor (ChecksVendorStatus), else they just sign in again. */
    public function endAll(string $vendorId): void;
}

<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Enums;

/** Suspending and reactivating come in KAN-315. */
enum VendorStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
}

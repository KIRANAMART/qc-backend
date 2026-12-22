<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Enums;

/** A vendor is never deleted in Release 1. Only SuspendVendor and ReactivateVendor change this. */
enum VendorStatus: string
{
    case Active = 'active';
    /** Staff can't sign in, products and locations are hidden, no new orders. */
    case Suspended = 'suspended';
}

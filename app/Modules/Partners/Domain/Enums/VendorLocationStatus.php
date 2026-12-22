<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Enums;

/** Worked out from the row, never stored (VendorLocation::status). */
enum VendorLocationStatus: string
{
    /** Hours, radius or delivery time are missing. */
    case Setup = 'setup';
    /** Switched on. It takes orders only inside its hours. */
    case Open = 'open';
    /** Switched off by the vendor, or never switched on. */
    case Closed = 'closed';
}

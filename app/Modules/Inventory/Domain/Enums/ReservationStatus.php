<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

enum ReservationStatus: string
{
    /** The customer is paying. Ends by itself. */
    case Held = 'held';

    /** Confirmed, waits for the packer. */
    case Committed = 'committed';

    /** Every line is packed or was missing. */
    case Packed = 'packed';

    /** Cancelled. */
    case Released = 'released';

    /** Not paid in time. A late payment can still bring it back. */
    case Expired = 'expired';
}

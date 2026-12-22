<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Enums;

enum VendorEventType: string
{
    case Edited = 'edited';
    case Suspended = 'suspended';
    case Reactivated = 'reactivated';
    // By the vendor itself (KAN-317). Switching a location on or off is only in the audit log.
    case LocationAdded = 'location_added';
    case LocationEdited = 'location_edited';
    case LocationRemoved = 'location_removed';
}

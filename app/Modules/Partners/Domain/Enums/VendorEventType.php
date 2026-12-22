<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Enums;

enum VendorEventType: string
{
    case Edited = 'edited';
    case Suspended = 'suspended';
    case Reactivated = 'reactivated';
}

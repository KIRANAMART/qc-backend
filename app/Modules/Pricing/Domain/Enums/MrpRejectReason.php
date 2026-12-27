<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Enums;

enum MrpRejectReason: string
{
    case PhotoNotReadable = 'photo_not_readable';
    case DifferentProduct = 'different_product';
    case NotHigher = 'not_higher';

    /** Then staff write a message. */
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::PhotoNotReadable => 'Photo is not readable',
            self::DifferentProduct => 'Different product or size',
            self::NotHigher => 'Printed MRP is not higher',
            self::Other => 'Other, see the message',
        };
    }
}

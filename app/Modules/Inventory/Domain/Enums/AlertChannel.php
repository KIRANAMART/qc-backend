<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

enum AlertChannel: string
{
    case Sms = 'sms';

    /** Only for customers without a confirmed mobile number. */
    case Email = 'email';
}

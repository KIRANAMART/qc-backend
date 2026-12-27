<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Enums;

/** What a line of the setting history is about. */
enum SettingSubject: string
{
    case Delivery = 'delivery';
    case Charges = 'charges';
    case Commission = 'commission';
    case Cod = 'cod';
}

<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Enums;

enum CouponAction: string
{
    case Added = 'added';
    case Changed = 'changed';
    case SwitchedOff = 'switched_off';
    case SwitchedOn = 'switched_on';
    case Deleted = 'deleted';
}

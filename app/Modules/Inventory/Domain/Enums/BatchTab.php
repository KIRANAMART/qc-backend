<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

enum BatchTab: string
{
    /** The last day to sell is near. */
    case Soon = 'soon';

    /** It is over: take them off the shelf. */
    case TakeOff = 'take_off';
    case NoDate = 'no_date';
    case All = 'all';
}

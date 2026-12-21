<?php

declare(strict_types=1);

namespace App\Modules\Stores\Domain\Enums;

/**
 * The manual switch of a store (STR-W2). Timings never change it: an open store outside its hours stays open.
 *   setup   never opened yet
 *   open    switched on by staff
 *   closed  switched off by staff, with a reason
 */
enum StoreStatus: string
{
    case Setup = 'setup';
    case Open = 'open';
    case Closed = 'closed';
}

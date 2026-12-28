<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

/** Why pieces went back with the driver. */
enum RefuseReason: string
{
    case Damaged = 'damaged';
    case WrongProduct = 'wrong_product';

    /** Too close to the best before date. */
    case ShortDate = 'short_date';
    case NotOrdered = 'not_ordered';
    case Other = 'other';
}

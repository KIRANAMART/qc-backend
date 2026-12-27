<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Enums;

/** Packed = closed pack with a label and an MRP. Loose = weighed or counted by the store. */
enum SoldAs: string
{
    case Packed = 'packed';
    case Loose = 'loose';
}

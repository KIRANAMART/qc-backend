<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

enum CountScope: string
{
    /** Everything the store keeps. */
    case Store = 'store';
    case Categories = 'categories';
    case Products = 'products';
}

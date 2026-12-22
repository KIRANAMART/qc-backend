<?php

declare(strict_types=1);

namespace App\Modules\Partners\Domain\Enums;

/** What a vendor sells. It decides which licences are needed. */
enum ProductGroup: string
{
    case Grocery = 'grocery';
    case FruitsVegetables = 'fruits_vegetables';
    case Dairy = 'dairy';
    case Frozen = 'frozen';
    case BasicMedicines = 'basic_medicines';

    public function isFood(): bool
    {
        return $this !== self::BasicMedicines;
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Enums;

/** What a supplier sells. It decides which licence we ask for. */
enum SupplyGroup: string
{
    case Food = 'food';
    case Medicines = 'medicines';
    case Other = 'other';
}

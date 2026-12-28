<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\LowStock;

final class NothingOnOrderYet implements FindsPiecesOnOrder
{
    public function of(array $storeIds): array
    {
        return [];
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\LowStock;

/** What is ordered from suppliers and not here yet. KAN-501 (purchase orders) binds the real one. */
interface FindsPiecesOnOrder
{
    /**
     * @param  list<string>  $storeIds
     * @return array<string, array<string, int>> store id => pack size id => pieces; nothing on order is left out
     */
    public function of(array $storeIds): array;
}

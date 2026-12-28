<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Ledger;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Inventory\Domain\Models\StockMovement;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;

final class DescribeMovements
{
    public function __construct(
        private readonly FindsPackSizes $packSizes,
        private readonly FindsDarkStores $stores,
    ) {}

    /**
     * @param  list<StockMovement>  $movements
     * @return array<string, MovementView> movement id => view
     */
    public function __invoke(array $movements): array
    {
        $packSizes = $this->packSizes->byIds(array_values(array_unique(array_map(fn (StockMovement $movement): string => $movement->pack_size_id, $movements))));
        $stores = $this->stores->all();
        $views = [];
        foreach ($movements as $movement) {
            $views[$movement->id] = new MovementView($movement, $stores[$movement->store_id], $packSizes[$movement->pack_size_id] ?? null);
        }

        return $views;
    }
}

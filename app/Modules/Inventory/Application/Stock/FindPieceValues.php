<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Inventory\Domain\Enums\ValueBasis;
use App\Modules\Inventory\Domain\PieceValue;
use App\Modules\Pricing\Contracts\Costs\FindsBuyingCosts;

final class FindPieceValues
{
    public function __construct(private readonly FindsBuyingCosts $costs) {}

    /**
     * @param  array<string, PackSize>  $packSizes
     * @return array<string, PieceValue> pack size id => value; without buying cost and MRP it is left out
     */
    public function __invoke(string $storeId, array $packSizes): array
    {
        $costs = $this->costs->of($storeId, array_map(strval(...), array_keys($packSizes)));
        $values = [];
        foreach ($packSizes as $id => $packSize) {
            if (isset($costs[$id])) {
                $values[$id] = new PieceValue($costs[$id], ValueBasis::Cost);
            } elseif ($packSize->mrpPaise !== null) {
                $values[$id] = new PieceValue($packSize->mrpPaise, ValueBasis::Mrp);
            }
        }

        return $values;
    }
}

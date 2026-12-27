<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Pricing\Domain\DecidePrice;
use App\Modules\Pricing\Domain\RuleBook;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

/** What the catalog and these rules give for pack sizes in stores, next to what is saved now. Changes nothing. */
final class PlanStorePrices
{
    public function __construct(
        private readonly FindsPackSizes $packSizes,
        private readonly LoadStorePrices $prices,
    ) {}

    /**
     * @param  array<string, DarkStoreSummary>  $stores
     * @param  list<string>  $packSizeIds
     * @return list<StorePriceWrite> a price that nothing gives is left out; one of a hidden product stays as it is, inside the MRP
     */
    public function __invoke(array $stores, array $packSizeIds, RuleBook $rules): array
    {
        $packSizes = $this->packSizes->byIds($packSizeIds);
        $rows = ($this->prices)(array_map(strval(...), array_keys($stores)), $packSizeIds);
        $plan = [];
        foreach ($packSizes as $id => $packSize) {
            foreach ($stores as $storeId => $store) {
                $row = $rows[$storeId][$id] ?? null;
                if ($row === null && ! $packSize->active) {
                    continue;
                }
                $decision = DecidePrice::now($packSize, $store, $row, $rules);
                if ($row !== null || $decision->pricePaise !== null) {
                    $plan[] = new StorePriceWrite($store, $packSize, $row, $decision, $row?->cost_paise);
                }
            }
        }

        return $plan;
    }
}

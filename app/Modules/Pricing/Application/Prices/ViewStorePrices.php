<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Pricing\Domain\DecidePrice;
use App\Modules\Pricing\Domain\Models\PriceRule;
use App\Modules\Pricing\Domain\RuleBook;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

/** Puts prices, catalog and rules together for the screen. */
final class ViewStorePrices
{
    public function __construct(private readonly LoadStorePrices $prices) {}

    /**
     * @param  array<string, DarkStoreSummary>  $stores
     * @param  array<string, PackSize>  $packSizes
     * @return list<StorePriceView> by store, then in the order of the pack sizes
     */
    public function __invoke(array $stores, array $packSizes): array
    {
        $rows = ($this->prices)(array_map(strval(...), array_keys($stores)), array_map(strval(...), array_keys($packSizes)));
        $rules = new RuleBook(PriceRule::query()->where('active', true)->get());
        $views = [];
        foreach ($stores as $storeId => $store) {
            foreach ($packSizes as $id => $packSize) {
                $row = $rows[$storeId][$id] ?? null;
                $views[] = new StorePriceView($store, $packSize, $row, $packSize->mrpPaise === null ? null
                    : DecidePrice::byRule($packSize, $store, $row?->cost_paise, DecidePrice::oldMrp($row, $packSize->mrpPaise), $rules));
            }
        }

        return $views;
    }
}

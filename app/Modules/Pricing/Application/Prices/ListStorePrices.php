<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Prices;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Pricing\Application\Shared\StoresInScope;
use App\Modules\Pricing\Domain\Enums\PriceOrigin;
use App\Modules\Pricing\Domain\Models\StorePrice;
use Illuminate\Pagination\LengthAwarePaginator;

/** GET /admin/v1/pricing/prices: every active pack size of the catalog in one store, with or without a price. */
final class ListStorePrices
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly FindsPackSizes $packSizes,
        private readonly ViewStorePrices $view,
    ) {}

    public function __invoke(StorePriceFilters $filters): StorePricePage
    {
        $store = $this->stores->one($filters->storeId);
        $ids = $this->packSizes->search($filters->packSizes);
        // Only what the tabs and the order need: a store has a few thousand rows at most.
        $rows = StorePrice::query()->where('store_id', $store->id)->get(['pack_size_id', 'price_paise', 'origin', 'cost_paise', 'rule_id', 'updated_at'])->keyBy('pack_size_id');

        $counts = ['all' => count($ids), 'no_price' => 0, 'hand' => 0, 'below_cost' => 0];
        $shown = [];
        foreach ($ids as $id) {
            $row = $rows->get($id);
            $is = ['no_price' => $row?->price_paise === null, 'hand' => $row?->origin === PriceOrigin::Hand, 'below_cost' => $row !== null && $row->isBelowCost()];
            foreach ($is as $status => $yes) {
                $counts[$status] += $yes ? 1 : 0;
            }
            if (($filters->status === null || $is[$filters->status->value]) && ($filters->ruleId === null || $row?->rule_id === $filters->ruleId)) {
                $shown[] = $id;
            }
        }
        if ($filters->sort === 'changed') {
            // Newest first; the sort is stable, so the rest stays A to Z.
            usort($shown, fn (string $a, string $b): int => ($rows->get($b)->updated_at ?? null) <=> ($rows->get($a)->updated_at ?? null));
        }

        $onPage = array_slice($shown, ($filters->page - 1) * $filters->perPage, $filters->perPage);
        $found = $this->packSizes->byIds($onPage);
        $packSizes = [];
        foreach ($onPage as $id) {
            if (isset($found[$id])) {
                $packSizes[$id] = $found[$id];
            }
        }

        return new StorePricePage(
            new LengthAwarePaginator(($this->view)([$store->id => $store], $packSizes), count($shown), $filters->perPage, $filters->page),
            $counts,
            $this->packSizes->pictures($onPage),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Catalog\Contracts\Masters\NamesCatalogMasters;
use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Catalog\Contracts\PackSizes\PackSizeSearch;
use App\Modules\Inventory\Domain\Enums\CountScope;
use App\Modules\Inventory\Domain\Models\StockItem;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

/** Which products belong to a count: what the store keeps, or for the very first count of a new store all active products. */
final class PlanCount
{
    public function __construct(
        private readonly FindsPackSizes $packSizes,
        private readonly NamesCatalogMasters $names,
    ) {}

    public function __invoke(CountChoice $choice): CountPlan
    {
        if ($choice->scope === CountScope::Products) {
            return new CountPlan($this->sorted($choice->packSizeIds), count($choice->packSizeIds) === 1 ? '1 chosen product' : count($choice->packSizeIds).' chosen products');
        }

        $kept = StockItem::ours()->where('store_id', $choice->storeId)->where('kept', true)->pluck('pack_size_id')->flip();
        $first = $kept->isEmpty();
        $search = fn (?string $categoryId): array => array_values(array_filter(
            $this->packSizes->search(new PackSizeSearch(categoryId: $categoryId, activeOnly: $first)), fn (string $id): bool => $first || $kept->has($id)));
        if ($choice->scope === CountScope::Store) {
            return new CountPlan($search(null), 'Whole store');
        }

        $names = $this->names->categories($choice->categoryIds);
        if (count($names) !== count($choice->categoryIds)) {
            throw new ModelNotFoundException;
        }
        $found = array_values(array_unique(array_merge(...array_map($search, $choice->categoryIds))));
        sort($names);

        return new CountPlan(count($choice->categoryIds) === 1 ? $found : $this->sorted($found), Str::limit(implode(', ', $names), 190));
    }

    /**
     * @param  list<string>  $ids
     * @return list<string> products A to Z
     */
    private function sorted(array $ids): array
    {
        $wanted = array_flip($ids);
        $sorted = array_values(array_filter($this->packSizes->search(new PackSizeSearch(activeOnly: false)), fn (string $id): bool => isset($wanted[$id])));

        return count($sorted) === count($ids) ? $sorted : throw new ModelNotFoundException;
    }
}

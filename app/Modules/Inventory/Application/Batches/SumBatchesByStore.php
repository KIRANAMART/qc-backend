<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Batches;

use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Domain\Enums\BatchTab;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

/** GET /admin/v1/inventory/batches/by-store: the store with the most to take off the shelf first. */
final class SumBatchesByStore
{
    private const TABS = [BatchTab::Soon, BatchTab::TakeOff, BatchTab::NoDate];

    public function __construct(private readonly StoresInScope $stores) {}

    /** @return list<StoreExpiry> */
    public function __invoke(int $days): array
    {
        $stores = $this->stores->all();
        $sums = [];
        foreach (self::TABS as $tab) {
            $sums[$tab->value] = BatchesOnShelf::tab(BatchesOnShelf::query(array_keys($stores)), $tab, $days)->toBase()->groupBy('store_id')->selectRaw('store_id, '.BatchesOnShelf::SUMS)->get()->keyBy('store_id');
        }
        $rows = array_values(array_map(fn (DarkStoreSummary $store): StoreExpiry => new StoreExpiry($store, array_map(fn ($of): array => [
            'batches' => (int) ($of[$store->id]->batches ?? 0), 'pieces' => (int) ($of[$store->id]->pieces ?? 0), 'value_paise' => (int) ($of[$store->id]->value_paise ?? 0),
        ], $sums)), $stores));
        usort($rows, fn (StoreExpiry $a, StoreExpiry $b): int => [$b->tabs['take_off']['pieces'], $b->tabs['soon']['pieces'], $a->store->code] <=> [$a->tabs['take_off']['pieces'], $a->tabs['soon']['pieces'], $b->store->code]);

        return $rows;
    }
}

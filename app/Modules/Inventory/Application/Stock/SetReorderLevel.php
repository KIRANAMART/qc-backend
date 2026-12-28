<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Shared\StockException;
use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;
use Illuminate\Support\Facades\DB;

/** PUT /admin/v1/inventory/stock/{stock_item}/reorder-level: in this store, or in all stores of its city that the staff member looks after. */
final class SetReorderLevel
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly LockStock $lock,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    /** @return int stores with another level than before */
    public function __invoke(StockItem $item, ?int $level, int $version, bool $wholeCity): int
    {
        $stores = $wholeCity ? array_keys(array_filter($this->stores->all(), fn (DarkStoreSummary $store): bool => $store->cityId === $item->city_id)) : [$item->store_id];

        return DB::transaction(function () use ($item, $level, $version, $stores): int {
            $ids = StockItem::ours()->where('pack_size_id', $item->pack_size_id)->whereIn('store_id', $stores)->pluck('id');
            $items = $this->lock->some(array_values($ids->all()));
            if ($items[$item->id]->version !== $version) {
                throw StockException::levelChangedByOthers([$items[$item->id]]);
            }

            return $this->save(array_map(fn (StockItem $one): array => [$one, $level], array_values($items)));
        });
    }

    /**
     * Inside a transaction, with the items locked.
     *
     * @param  list<array{0: StockItem, 1: int|null}>  $levels
     */
    public function save(array $levels): int
    {
        $changed = 0;
        foreach ($levels as [$item, $level]) {
            if ($item->reorder_level === $level) {
                continue;
            }
            $this->audit->record('inventory', 'stock.reorder_level_changed', 'stock_item', $item->id, ['reorder_level' => $item->reorder_level], ['reorder_level' => $level], cityId: $item->city_id, storeId: $item->store_id);
            $item->fill(['reorder_level' => $level, 'version' => $item->version + 1, 'level_changed_by_name' => $this->staff->name()])->save();
            $changed++;
        }

        return $changed;
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Inventory\Application\Shared\StockException;
use App\Modules\Inventory\Application\Shared\StoresInScope;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/** PUT /admin/v1/inventory/stock/reorder-levels: many products of one store, all or nothing. */
final class SetReorderLevels
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly LockStock $lock,
        private readonly SetReorderLevel $level,
    ) {}

    /**
     * @param  array<string, array{level: int|null, version: int}>  $levels  by stock item id
     * @return int products with another level than before
     */
    public function __invoke(string $storeId, array $levels): int
    {
        $store = $this->stores->one($storeId);

        return DB::transaction(function () use ($store, $levels): int {
            $items = $this->lock->some(array_keys($levels));
            $writes = $conflicts = [];
            foreach ($levels as $id => $new) {
                $item = $items[$id] ?? null;
                if ($item === null || $item->store_id !== $store->id) {
                    throw new ModelNotFoundException;
                }
                if ($item->version !== $new['version']) {
                    $conflicts[] = $item;
                }
                $writes[] = [$item, $new['level']];
            }
            if ($conflicts !== []) {
                throw StockException::levelChangedByOthers($conflicts);
            }

            return $this->level->save($writes);
        });
    }
}

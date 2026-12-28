<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

/** Stock items for a change, locked until the transaction ends. Always in the order of their ids, so two changes never block each other. */
final class LockStock
{
    public function one(string $id): StockItem
    {
        return $this->some([$id])[$id] ?? throw new ModelNotFoundException;
    }

    /**
     * @param  list<string>  $ids
     * @return array<string, StockItem> stock item id => item, only our own goods
     */
    public function some(array $ids): array
    {
        return StockItem::ours()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id')->all();
    }

    /**
     * Makes the missing ones, for goods that come in for the first time.
     *
     * @param  array<string, string>  $packSizes  pack size id => product id
     * @return array<string, StockItem> pack size id => item
     */
    public function orOpen(DarkStoreSummary $store, array $packSizes): array
    {
        $now = now();
        foreach (array_chunk($packSizes, 500, true) as $some) {
            StockItem::query()->insertOrIgnore(array_map(fn (string $packSizeId, string $productId): array => [
                'id' => strtolower((string) Str::ulid()), 'store_id' => $store->id, 'city_id' => $store->cityId,
                'pack_size_id' => $packSizeId, 'product_id' => $productId, 'created_at' => $now, 'updated_at' => $now,
            ], array_keys($some), $some));
        }

        return StockItem::ours()->where('store_id', $store->id)->whereIn('pack_size_id', array_keys($packSizes))->orderBy('id')->lockForUpdate()->get()->keyBy('pack_size_id')->all();
    }
}

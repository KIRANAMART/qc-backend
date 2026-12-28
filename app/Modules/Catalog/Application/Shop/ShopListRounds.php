<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Shop;

use App\Modules\Catalog\Contracts\StoreGoods\ClearsShopLists;
use App\Modules\Stores\Contracts\Serviceability\Serviceability;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Which lists of LoadRange still count. Each change of a price starts a new "round" for its store, vendor shop or city,
 * and a list is kept under the rounds it was read in. A slow reader that still has the old prices writes them into the
 * old round, where nobody looks any more. If clearing fails, the old list lasts until it expires.
 */
final class ShopListRounds implements ClearsShopLists
{
    private const ROUND = 'catalog.shop.round.v1.';

    /** Only has to be longer than any list is kept: then nothing from before the round is left. */
    private const KEEP_HOURS = 24;

    public function __construct(private readonly Repository $cache) {}

    public function clearAfterCommit(array $storeIds, array $vendorLocationIds = [], array $cityIds = []): void
    {
        $keys = self::keys($storeIds, $vendorLocationIds, $cityIds);
        if ($keys === []) {
            return;
        }
        DB::afterCommit(function () use ($keys): void {
            // The change is saved; without the cache server the lists are old for up to a minute.
            rescue(fn () => $this->cache->putMany(array_fill_keys($keys, (string) Str::ulid()), now()->addHours(self::KEEP_HOURS)));
        });
    }

    /** The same text until a price at this place changes. Read it before the goods. */
    public function at(Serviceability $place): string
    {
        $store = $place->store;
        $keys = self::keys($store === null ? [] : [$store->id], array_column($place->vendorLocations, 'id'), $store === null ? [] : [$store->cityId]);
        if ($keys === []) {
            return '';
        }
        sort($keys);

        return hash('sha256', (string) json_encode($this->cache->many($keys)));
    }

    /**
     * @param  list<string>  $storeIds
     * @param  list<string>  $vendorLocationIds
     * @param  list<string>  $cityIds
     * @return list<string>
     */
    private static function keys(array $storeIds, array $vendorLocationIds, array $cityIds): array
    {
        return [
            ...array_map(fn (string $id): string => self::ROUND."store.{$id}", $storeIds),
            ...array_map(fn (string $id): string => self::ROUND."shop.{$id}", $vendorLocationIds),
            ...array_map(fn (string $id): string => self::ROUND."city.{$id}", $cityIds),
        ];
    }
}

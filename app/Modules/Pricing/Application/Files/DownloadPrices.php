<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Pricing\Application\Shared\StoresInScope;
use App\Modules\Pricing\Domain\Enums\PriceOrigin;
use App\Modules\Pricing\Domain\Models\StorePrice;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;
use App\Support\Files\Csv;
use App\Support\Money\Rupees;
use Generator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** GET /admin/v1/pricing/prices/download: the prices of now as a CSV that can be changed and sent back. */
final class DownloadPrices
{
    private const COLUMNS = ['store_code', 'sku', 'selling_price', 'buying_cost', 'note', 'store', 'product', 'mrp', 'set_by'];

    private const CHUNK = 500;

    public function __construct(
        private readonly StoresInScope $stores,
        private readonly FindsPackSizes $packSizes,
    ) {}

    /** @return array{rows: int, pack_sizes: int, stores: int} */
    public function size(DownloadFilters $filters): array
    {
        [$stores, $ids, $rows] = $this->pairs($filters);

        return ['rows' => count($rows), 'pack_sizes' => count($ids), 'stores' => count($stores)];
    }

    public function csv(DownloadFilters $filters): string
    {
        [$stores, , $pairs] = $this->pairs($filters);
        if (count($pairs) > (int) config('pricing.files.max_rows')) {
            throw PriceFileException::tooLarge(count($pairs));
        }

        return Csv::write($this->lines($stores, $pairs));
    }

    /**
     * @param  array<string, DarkStoreSummary>  $stores
     * @param  list<array{0: string, 1: string, 2: object|null}>  $pairs
     * @return Generator<int, list<string|int|null>>
     */
    private function lines(array $stores, array $pairs): Generator
    {
        yield self::COLUMNS;
        $money = fn (mixed $paise): string => $paise === null ? '' : Rupees::plain((int) $paise);
        foreach (array_chunk($pairs, self::CHUNK) as $some) {
            $packSizes = $this->packSizes->byIds(array_values(array_unique(array_column($some, 1))));
            foreach ($some as [$storeId, $id, $row]) {
                if (isset($packSizes[$id])) {
                    yield [$stores[$storeId]->code, $packSizes[$id]->sku, $money($row->price_paise ?? null), $money($row->cost_paise ?? null), '',
                        $stores[$storeId]->name, $packSizes[$id]->label(), $money($packSizes[$id]->mrpPaise), (string) ($row->origin ?? '')];
                }
            }
        }
    }

    /** @return array{0: array<string, DarkStoreSummary>, 1: list<string>, 2: list<array{0: string, 1: string, 2: object|null}>} stores, pack sizes, and store + pack size + saved price */
    private function pairs(DownloadFilters $filters): array
    {
        $stores = array_filter($this->stores->all(), fn (DarkStoreSummary $store): bool => ($filters->storeId ?? $store->id) === $store->id && ($filters->cityId ?? $store->cityId) === $store->cityId);
        if ($stores === []) {
            throw new ModelNotFoundException;
        }
        $ids = $this->packSizes->search($filters->packSizes);
        $saved = [];
        foreach (StorePrice::query()->toBase()->whereIn('store_id', array_keys($stores))->get(['store_id', 'pack_size_id', 'price_paise', 'cost_paise', 'origin']) as $row) {
            $saved["{$row->store_id} {$row->pack_size_id}"] = $row;
        }
        $pairs = [];
        foreach (array_keys($stores) as $storeId) {
            foreach ($ids as $id) {
                $row = $saved["{$storeId} {$id}"] ?? null;
                if (match ($filters->only) {
                    'no_price' => ($row->price_paise ?? null) === null,
                    'hand' => ($row->origin ?? null) === PriceOrigin::Hand->value,
                    default => true,
                }) {
                    $pairs[] = [(string) $storeId, $id, $row];
                }
            }
        }

        return [$stores, $ids, $pairs];
    }
}

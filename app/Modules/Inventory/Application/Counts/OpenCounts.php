<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Inventory\Domain\Enums\CountStatus;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Inventory\Domain\Models\StockCountLine;
use Illuminate\Support\Facades\DB;

/** The counts of a store that are not decided yet. */
final class OpenCounts
{
    /** Until the transaction ends nobody else puts products into a count of this store. */
    public function lock(string $storeId): void
    {
        DB::select('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ["inventory.counts.{$storeId}"]);
    }

    public function number(string $storeId): int
    {
        return StockCount::query()->where('store_id', $storeId)->whereIn('status', [CountStatus::Counting, CountStatus::ToReview])->count();
    }

    /**
     * @param  list<string>  $packSizeIds
     * @return array{count: StockCount, products: int}|null the first count that has some of these products
     */
    public function with(string $storeId, array $packSizeIds): ?array
    {
        $wanted = array_flip($packSizeIds);
        $lines = StockCountLine::query()->toBase()->where('store_id', $storeId)->where('open', true)->orderBy('count_id')->get(['count_id', 'pack_size_id'])
            ->filter(fn (object $line): bool => isset($wanted[$line->pack_size_id]));
        $first = $lines->first();

        return $first === null ? null : ['count' => StockCount::query()->findOrFail($first->count_id), 'products' => $lines->where('count_id', $first->count_id)->count()];
    }
}

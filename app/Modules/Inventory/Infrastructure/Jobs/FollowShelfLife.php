<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Jobs;

use App\Modules\Catalog\Contracts\PackSizes\FollowsPackSizes;
use App\Modules\Inventory\Domain\Models\StockBatch;

/** The catalog changed pack sizes. Only those with a date on the shelf matter here. */
final class FollowShelfLife implements FollowsPackSizes
{
    private const PER_JOB = 200;

    public function packSizesChanged(array $packSizeIds): void
    {
        $onShelf = StockBatch::query()->whereIn('pack_size_id', $packSizeIds)->where('pieces', '>', 0)->whereNotNull('expires_on')->distinct()->pluck('pack_size_id');
        foreach ($onShelf->chunk(self::PER_JOB) as $some) {
            MoveSellUntil::dispatch(array_values($some->all()));
        }
    }
}

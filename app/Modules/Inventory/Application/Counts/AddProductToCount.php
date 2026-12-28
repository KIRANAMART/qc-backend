<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Catalog\Contracts\PackSizes\PackSizeSearch;
use App\Modules\Inventory\Application\Shared\StockException;
use App\Modules\Inventory\Domain\Models\StockCountLine;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/inventory/counts/{stock_count}/lines, for something on the shelf that is not in the list. */
final class AddProductToCount
{
    public function __construct(
        private readonly LockCount $counts,
        private readonly OpenCounts $open,
        private readonly FindsPackSizes $packSizes,
    ) {}

    public function __invoke(string $countId, ?string $packSizeId, ?string $barcode): StockCountLine
    {
        $packSize = $this->find($packSizeId, $barcode) ?? throw new ModelNotFoundException;

        return DB::transaction(function () use ($countId, $packSize): StockCountLine {
            $count = $this->counts->counting($countId);
            $line = StockCountLine::query()->where('count_id', $count->id)->where('pack_size_id', $packSize->id)->first();
            if ($line !== null) {
                return $line;
            }
            $this->open->lock($count->store_id);
            $other = $this->open->with($count->store_id, [$packSize->id]);
            if ($other !== null) {
                throw StockException::countedAlready($other['count'], 1);
            }

            return StockCountLine::query()->create([
                'count_id' => $count->id, 'store_id' => $count->store_id, 'pack_size_id' => $packSize->id, 'product_id' => $packSize->productId,
                'position' => 1 + (int) StockCountLine::query()->where('count_id', $count->id)->max('position'),
            ])->refresh();
        });
    }

    private function find(?string $packSizeId, ?string $barcode): ?PackSize
    {
        if ($packSizeId !== null) {
            return $this->packSizes->byIds([$packSizeId])[$packSizeId] ?? null;
        }
        foreach ($this->packSizes->byIds($this->packSizes->search(new PackSizeSearch(words: $barcode, activeOnly: false))) as $packSize) {
            if ($packSize->barcode === $barcode) {
                return $packSize;
            }
        }

        return null;
    }
}

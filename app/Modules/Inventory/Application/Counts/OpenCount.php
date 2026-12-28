<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Domain\Enums\CountStatus;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Inventory\Domain\Models\StockCountLine;
use Illuminate\Support\Str;

/** Saves a new count with its lines. Inside a transaction, with OpenCounts::lock(). */
final class OpenCount
{
    public function __construct(
        private readonly FindsPackSizes $packSizes,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    public function __invoke(CountChoice $choice, CountPlan $plan, string $cityId, ?StockCount $againOf = null): StockCount
    {
        $count = StockCount::query()->create([
            'store_id' => $choice->storeId, 'city_id' => $cityId, 'scope' => $choice->scope, 'category_ids' => $choice->categoryIds, 'title' => $plan->title,
            'status' => CountStatus::Counting, 'again_of_id' => $againOf?->id, 'created_by_id' => $this->staff->id(), 'created_by_name' => $this->staff->name(),
        ])->refresh();
        $packSizes = $this->packSizes->byIds($plan->packSizeIds);
        foreach (array_chunk($plan->packSizeIds, 500, true) as $some) {
            StockCountLine::query()->insert(array_map(fn (int $position, string $id): array => [
                'id' => strtolower((string) Str::ulid()), 'count_id' => $count->id, 'store_id' => $count->store_id, 'position' => $position + 1,
                'pack_size_id' => $id, 'product_id' => $packSizes[$id]->productId,
            ], array_keys($some), $some));
        }
        $this->audit->record('inventory', 'count.started', 'stock_count', $count->id,
            after: ['number' => $count->displayNumber(), 'title' => $count->title, 'products' => count($plan->packSizeIds)], cityId: $cityId, storeId: $count->store_id);

        return $count;
    }
}

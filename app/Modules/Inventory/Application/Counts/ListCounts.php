<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Domain\Enums\CountStatus;
use App\Modules\Inventory\Domain\Models\StockCount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/** GET /admin/v1/inventory/counts: the open ones first, then the newest. */
final class ListCounts
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly DescribeCounts $describe,
    ) {}

    /** @return LengthAwarePaginator<int, CountView> */
    public function __invoke(?string $storeId, ?CountStatus $status, int $perPage): LengthAwarePaginator
    {
        $page = StockCount::query()->whereIn('store_id', array_keys($this->stores->oneOrAll($storeId)))
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->orderByRaw("CASE WHEN status IN ('counting', 'to_review') THEN 0 ELSE 1 END")->orderByDesc('id')->paginate($perPage);

        return new LengthAwarePaginator($this->describe->many(array_values($page->items())), $page->total(), $page->perPage(), $page->currentPage());
    }
}

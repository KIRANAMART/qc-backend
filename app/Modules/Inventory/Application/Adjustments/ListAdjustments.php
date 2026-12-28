<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Adjustments;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Catalog\Contracts\PackSizes\PackSizeSearch;
use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Domain\Enums\AdjustmentStatus;
use App\Modules\Inventory\Domain\Models\StockAdjustment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/** GET /admin/v1/inventory/adjustments: newest first, but the waiting ones oldest first. */
final class ListAdjustments
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly FindsPackSizes $packSizes,
        private readonly DescribeAdjustments $describe,
    ) {}

    public function __invoke(AdjustmentFilters $filters): AdjustmentPage
    {
        $found = StockAdjustment::query()->whereIn('store_id', array_keys($this->stores->oneOrAll($filters->storeId)))
            ->when($filters->reason !== null, fn (Builder $query) => $query->where('reason', $filters->reason))
            ->when($filters->words !== null, fn (Builder $query) => $this->search($query, (string) $filters->words));
        $inDays = $found->clone()->where('created_at', '>=', $filters->days->from)->where('created_at', '<', $filters->days->until);
        $waiting = $found->clone()->where('status', AdjustmentStatus::Waiting);
        $counts = ['all' => $inDays->count(), 'waiting' => $waiting->count()];

        $page = $filters->status === AdjustmentStatus::Waiting
            ? $waiting->orderBy('id')->paginate($filters->perPage)
            : $inDays->when($filters->status !== null, fn (Builder $query) => $query->where('status', $filters->status))->orderByDesc('id')->paginate($filters->perPage);

        return new AdjustmentPage(new LengthAwarePaginator($this->describe->many(array_values($page->items())), $page->total(), $page->perPage(), $page->currentPage()), $counts);
    }

    /** @param  Builder<StockAdjustment>  $query */
    private function search(Builder $query, string $words): void
    {
        if (preg_match('/^AD-0*([0-9]{1,9})$/i', $words, $number) === 1) {
            $query->where('number', (int) $number[1]);

            return;
        }
        $query->whereIn('pack_size_id', $this->packSizes->search(new PackSizeSearch(words: $words, activeOnly: false)));
    }
}

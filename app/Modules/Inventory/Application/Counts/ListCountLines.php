<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Catalog\Contracts\PackSizes\PackSizeSearch;
use App\Modules\Inventory\Domain\Enums\CountLineFilter;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Inventory\Domain\Models\StockCountLine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/** GET /admin/v1/inventory/counts/{stock_count}/lines: in the order of the list, after counting the most expensive differences first. */
final class ListCountLines
{
    public function __construct(
        private readonly FindsPackSizes $packSizes,
        private readonly DescribeCountLines $describe,
    ) {}

    /** @return LengthAwarePaginator<int, CountLineView> */
    public function __invoke(StockCount $count, CountLineFilters $filters): LengthAwarePaginator
    {
        $counted = $count->submitted_at !== null;
        if (! $counted && in_array($filters->show, [CountLineFilter::Differences, CountLineFilter::AsExpected], true)) {
            throw ValidationException::withMessages(['show' => 'Differences are shown when the counting is finished.']);
        }
        $lines = StockCountLine::query()->where('count_id', $count->id)
            ->when($filters->words !== null, fn (Builder $query) => $query->whereIn('pack_size_id', $this->packSizes->search(new PackSizeSearch(words: $filters->words, activeOnly: false))));
        match ($filters->show) {
            CountLineFilter::Left => $lines->whereNull('counted'),
            CountLineFilter::Counted => $lines->whereNotNull('counted'),
            CountLineFilter::Differences => $lines->whereColumn('counted', '<>', 'expected'),
            CountLineFilter::AsExpected => $lines->whereColumn('counted', 'expected'),
            null => null,
        };
        if ($counted) {
            $lines->orderByRaw('abs(counted - expected) * coalesce(piece_value_paise, 0) DESC NULLS LAST, abs(counted - expected) DESC NULLS LAST');
        }
        $page = $lines->orderBy('position')->paginate($filters->perPage);

        return new LengthAwarePaginator($this->describe->many($count, array_values($page->items())), $page->total(), $page->perPage(), $page->currentPage());
    }
}

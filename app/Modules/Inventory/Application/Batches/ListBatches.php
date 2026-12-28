<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Batches;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Catalog\Contracts\PackSizes\PackSizeSearch;
use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Domain\Enums\BatchTab;
use App\Modules\Inventory\Domain\Models\StockBatch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/** GET /admin/v1/inventory/batches: the near-expiry report. What has to be sold first comes first. */
final class ListBatches
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly FindsPackSizes $packSizes,
        private readonly DescribeBatches $describe,
    ) {}

    public function __invoke(BatchFilters $filters): BatchPage
    {
        $found = BatchesOnShelf::query(array_keys($this->stores->oneOrAll($filters->storeId)))->when($filters->words !== null, fn (Builder $query) => $query->where(fn (Builder $any) => $any
            ->whereRaw('lower(batch_number) = ?', [mb_strtolower((string) $filters->words)])
            ->orWhereIn('pack_size_id', $this->packSizes->search(new PackSizeSearch(words: $filters->words, activeOnly: false)))));
        $tabs = [];
        foreach (BatchTab::cases() as $tab) {
            $sums = BatchesOnShelf::tab($found->clone(), $tab, $filters->days)->toBase()->selectRaw(BatchesOnShelf::SUMS)->first();
            $tabs[$tab->value] = ['batches' => (int) $sums?->batches, 'pieces' => (int) $sums?->pieces, 'value_paise' => (int) $sums?->value_paise];
        }
        $page = StockBatch::firstOut(BatchesOnShelf::tab($found, $filters->tab, $filters->days))->paginate($filters->perPage);

        return new BatchPage(new LengthAwarePaginator($this->describe->many(array_values($page->items())), $page->total(), $page->perPage(), $page->currentPage()), $tabs);
    }
}

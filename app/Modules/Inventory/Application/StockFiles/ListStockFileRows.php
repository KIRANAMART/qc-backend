<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Catalog\Contracts\Listings\FindsListings;
use App\Modules\Inventory\Domain\Enums\StockFileRowStatus;
use App\Modules\Inventory\Domain\Models\StockFile;
use App\Modules\Inventory\Domain\Models\StockFileRow;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/** GET /vendor/v1/inventory/stock-files/{stock_file}/rows, in the order of the file. */
final class ListStockFileRows
{
    public function __construct(private readonly FindsListings $listings) {}

    /** @return LengthAwarePaginator<int, StockFileRowView> */
    public function __invoke(StockFile $file, ?string $show, int $perPage): LengthAwarePaginator
    {
        $page = $file->lines()
            ->when($show === 'problems', fn (Builder $query) => $query->where('status', StockFileRowStatus::LeftOut))
            ->when($show === 'look_again', fn (Builder $query) => $query->whereNotNull('look_again'))
            ->when($show === 'changes', fn (Builder $query) => $query->whereIn('status', [StockFileRowStatus::Checked, StockFileRowStatus::Saved]))
            ->orderBy('line')->paginate($perPage)->withQueryString();
        $rows = collect($page->items());
        $listings = $this->listings->ofVendor($file->vendor_id, array_values($rows->pluck('listing_id')->filter()->all()));

        return $page->setCollection($rows->map(fn (StockFileRow $row): StockFileRowView => new StockFileRowView($row, ($listings[(string) $row->listing_id] ?? null)?->label)));
    }
}

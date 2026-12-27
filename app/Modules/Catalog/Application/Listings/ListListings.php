<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Application\Products\PackSizeRules;
use App\Modules\Catalog\Application\Shared\SearchWords;
use App\Modules\Catalog\Domain\Enums\ListingStatus;
use App\Modules\Catalog\Domain\Enums\ProductRequestStatus;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Partners\Contracts\VendorShop;
use Illuminate\Database\Query\Builder;

/** GET /vendor/v1/catalog/listings: A to Z, then in the order of the pack sizes. */
final class ListListings
{
    public function __construct(
        private readonly LoadCategoryTree $tree,
        private readonly ListingQuery $listings,
        private readonly DescribeListings $describe,
    ) {}

    public function __invoke(VendorShop $shop, ListingFilters $filters): ListingPage
    {
        $tree = ($this->tree)();
        $inPlace = fn (): Builder => $this->listings->ofShop($shop, $tree)
            ->when($filters->locationId !== null, fn (Builder $query) => $query->where('location_id', $filters->locationId));

        $page = $inPlace()
            ->when($filters->status !== null, fn (Builder $query) => $query->where('status', $filters->status?->value))
            ->when($filters->categoryId !== null, fn (Builder $query) => $query->whereIn('category_id', $tree->idsBelow((string) $filters->categoryId)))
            ->when($filters->search !== null, fn (Builder $query) => self::search($query, (string) $filters->search))
            ->orderBy('sort_name')->orderBy('product_id')->orderBy('position')->orderBy('id')
            ->paginate($filters->perPage)
            ->withQueryString();

        $ids = array_values(array_map(fn (object $row): string => (string) ($row->id ?? ''), $page->items()));

        return new ListingPage(
            $page->setCollection(collect($this->describe->many($shop, $ids, $tree))),
            $this->counts($inPlace()),
            VendorProductRequest::query()->where('vendor_id', $shop->id)->where('status', ProductRequestStatus::Waiting)->count(),
        );
    }

    /** Every word in the brand, name or size ("amul 500 ml"), or the start of a barcode. */
    public static function search(Builder $query, string $search): void
    {
        $code = str_replace(' ', '', $search);

        $query->where(fn (Builder $any) => $any
            ->where(fn (Builder $all) => SearchWords::apply($all, 'words', $search))
            ->when(ctype_digit($code), fn (Builder $q) => $q
                ->orWhere('barcode', 'like', "{$code}%")
                ->orWhereRaw("lpad(barcode, 14, '0') = ?", [PackSizeRules::barcodeKey($code)])));
    }

    /**
     * For the tabs: everything at the location, whatever the search is.
     *
     * @return array{all: int, live: int, paused: int, to_finish: int, stopped: int}
     */
    private function counts(Builder $query): array
    {
        $counts = $query->selectRaw('status, count(*) as listings')->groupBy('status')->pluck('listings', 'status');
        $of = fn (ListingStatus $status): int => (int) $counts->get($status->value, 0);

        return [
            'all' => (int) $counts->sum(),
            'live' => $of(ListingStatus::Live),
            'paused' => $of(ListingStatus::Paused),
            'to_finish' => $of(ListingStatus::ToFinish),
            'stopped' => $of(ListingStatus::Stopped),
        ];
    }
}

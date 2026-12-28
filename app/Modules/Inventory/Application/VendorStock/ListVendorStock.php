<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Catalog\Contracts\Listings\ListingSearch;
use App\Modules\Inventory\Domain\Enums\VendorStockStatus;
use Illuminate\Pagination\LengthAwarePaginator;

/** GET /vendor/v1/inventory/stock: everything the vendor sells, with or without a number. */
final class ListVendorStock
{
    public function __construct(
        private readonly SignedInVendor $vendor,
        private readonly LoadVendorStock $load,
        private readonly DescribeVendorStock $describe,
    ) {}

    public function __invoke(VendorStockFilters $filters): VendorStockPage
    {
        $shop = $this->vendor->shop();
        // The tabs count everything at this place, also while somebody searches.
        $all = ($this->load)($shop, new ListingSearch(locationId: $filters->search->locationId), $filters->storeId);
        $narrow = $filters->search->words !== null || $filters->search->categoryId !== null || $filters->search->listingIds !== null;
        $found = $narrow ? array_intersect_key($all, ($this->load)($shop, $filters->search, $filters->storeId)) : $all;
        $shown = array_values(array_filter($found, fn (ListingStock $row): bool => self::has($row, $filters->status)));
        $count = fn (string $status): int => count(array_filter($all, fn (ListingStock $row): bool => self::has($row, $status)));

        return new VendorStockPage(
            new LengthAwarePaginator(($this->describe)(array_slice($shown, ($filters->page - 1) * $filters->perPage, $filters->perPage)), count($shown), $filters->perPage, $filters->page),
            ['all' => count($all), 'low' => $count('low'), 'out' => $count('out'), 'not_counted' => $count('not_counted'), 'low_stock' => $count('low_stock')],
            $count('no_level'),
        );
    }

    private static function has(ListingStock $row, ?string $status): bool
    {
        return match ($status) {
            null => true,
            'out' => $row->status()->isOut(),
            'low_stock' => $row->status()->needsGoods(),
            'no_level' => $row->withoutLevel(),
            default => $row->status() === VendorStockStatus::from($status),
        };
    }
}

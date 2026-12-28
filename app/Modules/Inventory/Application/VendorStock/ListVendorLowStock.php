<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use Illuminate\Pagination\LengthAwarePaginator;

/** GET /vendor/v1/inventory/low-stock: worked out when it is asked for, so it is never out of date. */
final class ListVendorLowStock
{
    public function __construct(
        private readonly SignedInVendor $vendor,
        private readonly LoadVendorStock $load,
        private readonly DescribeVendorStock $describe,
    ) {}

    public function __invoke(VendorStockFilters $filters): VendorStockPage
    {
        $all = ($this->load)($this->vendor->shop(), $filters->search, $filters->storeId);
        $low = array_values(array_filter($all, fn (ListingStock $row): bool => $row->status()->needsGoods()));
        $out = array_filter($low, fn (ListingStock $row): bool => $row->status()->isOut());
        $shown = match ($filters->status) {
            'out' => array_values($out),
            'low' => array_values(array_filter($low, fn (ListingStock $row): bool => ! $row->status()->isOut())),
            default => $low,
        };
        // Nothing to sell first, then the smallest part of the level. The same ones stay A to Z.
        usort($shown, fn (ListingStock $one, ListingStock $other): int => self::share($one) <=> self::share($other));

        return new VendorStockPage(
            new LengthAwarePaginator(($this->describe)(array_slice($shown, ($filters->page - 1) * $filters->perPage, $filters->perPage)), count($shown), $filters->perPage, $filters->page),
            ['all' => count($low), 'out' => count($out), 'low' => count($low) - count($out)],
            count(array_filter($all, fn (ListingStock $row): bool => $row->withoutLevel())),
        );
    }

    private static function share(ListingStock $row): float
    {
        return $row->status()->isOut() ? -1.0 : $row->toSell() / max(1, $row->level->low_at ?? 1);
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;

/** Adds names and pictures of the catalog, and in our dark stores how many are where. */
final class DescribeVendorStock
{
    public function __construct(
        private readonly FindsPackSizes $packSizes,
        private readonly FindsDarkStores $stores,
    ) {}

    /**
     * @param  list<ListingStock>  $rows
     * @return list<VendorStockView>
     */
    public function __invoke(array $rows): array
    {
        $ids = array_values(array_unique(array_map(fn (ListingStock $row): string => $row->listing->packSizeId, $rows)));
        $packSizes = $this->packSizes->byIds($ids);
        $pictures = $this->packSizes->pictures($ids);

        return array_map(fn (ListingStock $row): VendorStockView => new VendorStockView(
            $row, $packSizes[$row->listing->packSizeId], $pictures[$row->listing->packSizeId] ?? null, $row->listing->locationId === null ? $this->places($row) : [],
        ), $rows);
    }

    /** @return list<array{id: string, name: string, on_hand: int, reserved: int, to_sell: int}> A to Z */
    private function places(ListingStock $row): array
    {
        $stores = $row->items === [] ? [] : $this->stores->all();
        $places = array_map(fn (StockItem $item): array => [
            'id' => (string) $item->store_id, 'name' => ($stores[(string) $item->store_id] ?? null)->name ?? '', 'on_hand' => $item->on_hand, 'reserved' => $item->reserved, 'to_sell' => $item->available(),
        ], $row->items);
        usort($places, fn (array $one, array $other): int => $one['name'] <=> $other['name']);

        return $places;
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Catalog\Contracts\Listings\ListingSearch;
use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Inventory\Application\VendorStock\ListingStock;
use App\Modules\Inventory\Application\VendorStock\LoadVendorStock;
use App\Modules\Inventory\Application\VendorStock\SignedInVendor;
use App\Modules\Partners\Contracts\FindsVendorShops;
use App\Support\Files\Csv;
use Generator;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/** GET /vendor/v1/inventory/stock/download: the stock of one location as a CSV that can be changed and sent back. */
final class DownloadVendorStock
{
    private const CHUNK = 500;

    public function __construct(
        private readonly SignedInVendor $vendor,
        private readonly FindsVendorShops $shops,
        private readonly LoadVendorStock $load,
        private readonly FindsPackSizes $packSizes,
    ) {}

    public function size(StockDownloadFilters $filters): int
    {
        return count($this->rows($filters)[1]);
    }

    public function csv(StockDownloadFilters $filters): string
    {
        [$location, $rows] = $this->rows($filters);
        if (count($rows) > (int) config('inventory.vendor_stock.files.max_rows')) {
            throw StockFileException::tooLarge(count($rows));
        }

        return Csv::write($this->lines($location, $rows));
    }

    /** @return array{0: string, 1: list<ListingStock>} name of the location, and its products without the ones we stopped */
    private function rows(StockDownloadFilters $filters): array
    {
        $shop = $this->vendor->shopThatCounts();
        $location = $this->shops->locationNames($shop->id)[$filters->locationId] ?? throw new ModelNotFoundException;
        $rows = array_filter(($this->load)($shop, new ListingSearch(locationId: $filters->locationId, categoryId: $filters->categoryId)), fn (ListingStock $row): bool => ! $row->listing->stopped() && match ($filters->only) {
            'low' => $row->status()->needsGoods(),
            'not_counted' => ! $row->counted(),
            default => true,
        });

        return [$location, array_values($rows)];
    }

    /**
     * @param  list<ListingStock>  $rows
     * @return Generator<int, list<string|int|null>>
     */
    private function lines(string $location, array $rows): Generator
    {
        yield StockFileColumns::DOWNLOAD;
        foreach (array_chunk($rows, self::CHUNK) as $some) {
            $packSizes = $this->packSizes->byIds(array_map(fn (ListingStock $row): string => $row->listing->packSizeId, $some));
            foreach ($some as $row) {
                $packSize = $packSizes[$row->listing->packSizeId];
                $onHand = $row->counted() ? $row->onHand() : null;
                // Only yes: a "no" that nobody touched would put a product on sale that was marked as sold out meanwhile.
                yield [$packSize->sku, $onHand, $onHand, $row->soldOut() === null ? '' : 'yes', $row->level?->low_at, $location, $packSize->productName, implode(', ', array_filter([$packSize->sizeLabel, $packSize->detail]))];
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Inventory\Application\Stock\ListReservedPieces;
use App\Modules\Inventory\Application\Stock\ReservedPieces;
use App\Modules\Inventory\Domain\Models\StockItem;

/** GET /vendor/v1/inventory/stock/{listing}/reserved: which orders hold the pieces. The orders come with KAN-503, through ListReservedPieces. */
final class ListVendorReserved
{
    public function __construct(
        private readonly FindVendorItems $items,
        private readonly ListReservedPieces $reserved,
    ) {}

    /** @return list<ReservedPieces> */
    public function __invoke(string $listingId): array
    {
        return array_merge(...array_map(fn (StockItem $item): array => ($this->reserved)($item), ($this->items)($listingId)));
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\Models\StockMovement;
use App\Modules\Stores\Contracts\Stores\FindsDarkStores;
use Illuminate\Pagination\CursorPaginator;

/** GET /vendor/v1/inventory/stock/{listing}/history: the ledger of one product, newest first. */
final class ListVendorMovements
{
    public function __construct(
        private readonly FindVendorItems $items,
        private readonly FindsDarkStores $stores,
    ) {}

    /** @return CursorPaginator<int, VendorMovement> */
    public function __invoke(string $listingId, ?string $storeId, int $perPage): CursorPaginator
    {
        $items = array_map(fn (StockItem $item): string => $item->id, ($this->items)($listingId, $storeId));
        $page = StockMovement::query()->whereIn('stock_item_id', $items)->orderByDesc('seq')->cursorPaginate($perPage)->withQueryString();
        $stores = $page->contains(fn (StockMovement $movement): bool => $movement->store_id !== null) ? $this->stores->all() : [];

        return $page->through(fn (StockMovement $movement): VendorMovement => new VendorMovement($movement, $movement->store_id === null ? null : ($stores[$movement->store_id] ?? null)?->name));
    }
}

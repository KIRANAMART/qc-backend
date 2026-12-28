<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Catalog\Contracts\Listings\MarksListingsReady;
use App\Modules\Inventory\Application\Stock\ClearShopsOf;
use App\Modules\Inventory\Domain\Models\StockItem;

/** A first count of 0. Nothing moves, so the ledger has no line, but the product is counted now and shows as out of stock. */
final class CountNothing
{
    public function __construct(
        private readonly MarksListingsReady $listings,
        private readonly ClearShopsOf $clearShops,
    ) {}

    /** @param  list<StockItem>  $items  locked */
    public function __invoke(array $items): void
    {
        $first = array_values(array_filter($items, fn (StockItem $item): bool => $item->counted_at === null));
        if ($first === []) {
            return;
        }
        foreach ($first as $item) {
            $item->fill(['counted_at' => now(), 'stock_changed_at' => now()])->save();
        }
        $this->listings->stockCounted(array_values(array_filter(array_map(fn (StockItem $item): ?string => $item->listing_id, $first))));
        ($this->clearShops)($first);
    }
}

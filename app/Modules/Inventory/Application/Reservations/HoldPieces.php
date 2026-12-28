<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Reservations;

use App\Modules\Inventory\Application\Availability\FindStockItems;
use App\Modules\Inventory\Application\Availability\ShowStock;
use App\Modules\Inventory\Application\Stock\ChangeStock;
use App\Modules\Inventory\Application\Stock\StockChange;
use App\Modules\Inventory\Contracts\Stock\ShortLine;
use App\Modules\Inventory\Contracts\Stock\StockLine;
use App\Modules\Inventory\Contracts\Stock\StockRefused;
use App\Modules\Inventory\Domain\Models\StockReservation;

/** Locks the stock items, looks at every line, and reserves all of them or none. */
final class HoldPieces
{
    public function __construct(
        private readonly FindStockItems $items,
        private readonly ChangeStock $change,
    ) {}

    /**
     * Inside a transaction, with the reservation locked.
     *
     * @param  non-empty-list<StockLine>  $lines  each goods once
     */
    public function __invoke(StockReservation $reservation, array $lines): void
    {
        $items = $this->items->locked($lines);
        $short = $changes = $rows = [];
        foreach ($lines as $line) {
            $item = $items[$line->key()] ?? null;
            $available = $item?->available() ?? 0;
            $most = ShowStock::of($available)->most;
            if ($item === null || $line->quantity > $most) {
                $short[] = new ShortLine($line, $most, overLimit: $most < $available);

                continue;
            }
            $changes[] = StockChange::reserve($item, $line->quantity);
            $rows[] = ['stock_item_id' => $item->id, 'pack_size_id' => $line->packSizeId, 'listing_id' => $line->listingId, 'store_id' => $line->storeId, 'quantity' => $line->quantity, 'held' => $line->quantity];
        }
        if ($short !== []) {
            throw new StockRefused($short);
        }
        ($this->change)($changes);
        $reservation->lines()->delete();
        $reservation->lines()->createMany($rows);
    }
}

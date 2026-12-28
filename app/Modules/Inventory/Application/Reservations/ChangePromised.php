<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Reservations;

use App\Modules\Inventory\Application\Stock\ChangeStock;
use App\Modules\Inventory\Application\Stock\MovementSource;
use App\Modules\Inventory\Application\Stock\StockChange;
use App\Modules\Inventory\Domain\Enums\MovementType;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\Models\StockReservationLine;

/** Packs or frees the pieces of some lines, with their stock items locked in the order of the ids. */
final class ChangePromised
{
    public function __construct(private readonly ChangeStock $change) {}

    /**
     * Inside a transaction, with the reservation locked.
     *
     * @param  list<StockReservationLine>  $lines  that still hold pieces
     * @param  callable(StockItem, StockReservationLine): StockChange  $what
     */
    public function __invoke(array $lines, callable $what): void
    {
        $items = StockItem::query()->whereKey(array_map(fn (StockReservationLine $line): string => $line->stock_item_id, $lines))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        ($this->change)(array_map(fn (StockReservationLine $line): StockChange => $what($items[$line->stock_item_id], $line), $lines));

        // The vendor took the product off its list while an order had these pieces. Nobody can sell them any more (VendorStock\FollowListings).
        $orphans = $items->filter(fn (StockItem $item): bool => $item->location_id !== null && $item->listing_id === null && $item->free() > 0);
        ($this->change)(array_values($orphans->map(fn (StockItem $item): StockChange => StockChange::move($item, -$item->free(),
            new MovementSource(MovementType::Adjust, 'listing_removed', $item->id, 'Taken off the list')))->all()));
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Catalog\Contracts\Listings\ListingState;
use App\Modules\Inventory\Domain\Enums\StockStatus;
use App\Modules\Inventory\Domain\Enums\VendorStockStatus;
use App\Modules\Inventory\Domain\Models\ListingLevel;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\ReorderLevel;

/** A product of a vendor with its numbers: at one location, or together in all our dark stores. */
final readonly class ListingStock
{
    /** @param  list<StockItem>  $items  one at an own location, one per store in our dark stores, none before the first count */
    public function __construct(
        public ListingState $listing,
        public array $items,
        public ?ListingLevel $level,
    ) {}

    public function counted(): bool
    {
        return array_any($this->items, fn (StockItem $item): bool => $item->counted_at !== null);
    }

    public function onHand(): int
    {
        return array_sum(array_map(fn (StockItem $item): int => $item->on_hand, $this->items));
    }

    public function reserved(): int
    {
        return array_sum(array_map(fn (StockItem $item): int => $item->reserved, $this->items));
    }

    public function toSell(): int
    {
        return array_sum(array_map(fn (StockItem $item): int => $item->available(), $this->items));
    }

    /** The one whose switch says sold out; only at own locations. */
    public function soldOut(): ?StockItem
    {
        return array_find($this->items, fn (StockItem $item): bool => $item->sold_out_at !== null);
    }

    public function status(): VendorStockStatus
    {
        return match (true) {
            $this->listing->stopped() => VendorStockStatus::Stopped,
            ! $this->counted() => VendorStockStatus::NotCounted,
            $this->listing->paused => VendorStockStatus::Paused,
            $this->soldOut() !== null => VendorStockStatus::SoldOut,
            default => match (ReorderLevel::status($this->toSell(), $this->level?->low_at)) {
                StockStatus::Out => VendorStockStatus::Out,
                StockStatus::Low => VendorStockStatus::Low,
                default => VendorStockStatus::InStock,
            },
        };
    }

    public function withoutLevel(): bool
    {
        return $this->level === null && ! $this->listing->stopped();
    }
}

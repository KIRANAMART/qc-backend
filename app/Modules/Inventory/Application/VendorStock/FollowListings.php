<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Catalog\Contracts\Listings\FindsListings;
use App\Modules\Catalog\Contracts\Listings\FollowsListings;
use App\Modules\Catalog\Contracts\Listings\ListingSummary;
use App\Modules\Catalog\Contracts\Listings\MarksListingsReady;
use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Inventory\Application\Stock\ChangeStock;
use App\Modules\Inventory\Application\Stock\MovementSource;
use App\Modules\Inventory\Application\Stock\StockChange;
use App\Modules\Inventory\Domain\Enums\MovementType;
use App\Modules\Inventory\Domain\Models\ListingLevel;
use App\Modules\Inventory\Domain\Models\StockItem;

/**
 * A removed product never comes back with the same id. At an own location its pieces leave the ledger; in our dark stores the
 * goods are still there, and belong to the product again when the vendor adds it again.
 */
final class FollowListings implements FollowsListings
{
    public function __construct(
        private readonly FindsListings $listings,
        private readonly MarksListingsReady $ready,
        private readonly ChangeStock $change,
        private readonly CurrentVendorUser $user,
    ) {}

    public function listingsAdded(string $vendorId, array $listingIds): void
    {
        $counted = [];
        foreach (array_filter($this->listings->ofVendor($vendorId, $listingIds), fn (ListingSummary $listing): bool => $listing->locationId === null) as $id => $listing) {
            $items = StockItem::query()->where('vendor_id', $vendorId)->where('pack_size_id', $listing->packSizeId)->whereNotNull('store_id');
            (clone $items)->update(['listing_id' => $id]);
            if ($items->whereNotNull('counted_at')->exists()) {
                $counted[] = (string) $id;
            }
        }
        if ($counted !== []) {
            $this->ready->stockCounted($counted);
        }
    }

    public function listingsRemoved(string $vendorId, array $listingIds): void
    {
        ListingLevel::query()->whereIn('listing_id', $listingIds)->delete();
        $items = StockItem::query()->where('vendor_id', $vendorId)->whereIn('listing_id', $listingIds)->orderBy('id')->lockForUpdate()->get();
        $left = $items->filter(fn (StockItem $item): bool => $item->location_id !== null && $item->free() > 0);
        ($this->change)(array_values($left->map(fn (StockItem $item): StockChange => StockChange::move($item, -$item->free(),
            new MovementSource(MovementType::Adjust, 'listing_removed', (string) $item->listing_id, 'Taken off the list', $this->user->id(), $this->user->name())))->all()));
        foreach ($items as $item) {
            $item->update(['listing_id' => null, 'kept' => $item->location_id === null || $item->on_hand > 0]);
        }
    }
}

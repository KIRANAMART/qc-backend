<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\VendorStock;

use App\Modules\Catalog\Contracts\Listings\FindsListingStock;
use App\Modules\Inventory\Domain\Models\StockItem;
use Illuminate\Database\Eloquent\Builder;

/** Pieces of vendors for the shop pages, the cart and the vendor portal (Catalog\Contracts\Listings). */
final class FindListingStock implements FindsListingStock
{
    public function of(array $listingIds, ?string $storeId = null): array
    {
        $stock = [];
        foreach (StockItem::query()->whereIn('listing_id', $listingIds)->whereNotNull('counted_at')->when($storeId !== null, fn (Builder $query) => $query->where('store_id', $storeId))->get() as $item) {
            $stock[(string) $item->listing_id] = ($stock[(string) $item->listing_id] ?? 0) + $item->available();
        }

        return $stock;
    }
}

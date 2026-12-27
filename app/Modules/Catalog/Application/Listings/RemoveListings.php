<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Contracts\Listings\CountsOpenListingOrders;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Partners\Contracts\VendorShop;

/** Takes listings out of the vendor's products for good; their price and stock go too. Not while an open order has one. */
final class RemoveListings
{
    public function __construct(
        private readonly ChangeListings $change,
        private readonly CountsOpenListingOrders $orders,
        private readonly ListingAudit $audit,
    ) {}

    /** @param  list<string>  $ids */
    public function __invoke(VendorShop $shop, array $ids): ChangedListings
    {
        return ($this->change)($shop, $ids, 'removed', function () use ($shop, $ids) {
            $open = $this->orders->of($ids);

            return function (VendorListing $listing) use ($shop, $open): bool {
                if (($open[$listing->id] ?? 0) > 0) {
                    throw ListingException::openOrders($open[$listing->id]);
                }
                $listing->delete();
                $this->audit->listing('removed', $shop, $listing);

                return true;
            };
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Identity\Contracts\CurrentVendorUser;
use App\Modules\Partners\Contracts\VendorShop;

/** The vendor's switch off: no new orders from now on, placed ones go on. Price and stock are kept. */
final class PauseListings
{
    public function __construct(
        private readonly ChangeListings $change,
        private readonly CurrentVendorUser $user,
        private readonly ListingAudit $audit,
    ) {}

    /** @param  list<string>  $ids */
    public function __invoke(VendorShop $shop, array $ids): ChangedListings
    {
        return ($this->change)($shop, $ids, 'paused', fn () => function (VendorListing $listing) use ($shop): bool {
            if ($listing->paused_at !== null) {
                return false;
            }
            $listing->fill(['paused_at' => now(), 'paused_by_id' => $this->user->id(), 'paused_by_name' => $this->user->name()])->save();
            $this->audit->listing('paused', $shop, $listing, ['paused' => false], ['paused' => true]);

            return true;
        });
    }
}

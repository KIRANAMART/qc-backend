<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Application\Categories\LoadCategoryTree;
use App\Modules\Catalog\Domain\Enums\ListingStop;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Partners\Contracts\VendorShop;

/** The vendor's switch on. Customers see it when it also has a price and stock count. */
final class ResumeListings
{
    public function __construct(
        private readonly ChangeListings $change,
        private readonly ListingQuery $listings,
        private readonly LoadCategoryTree $tree,
        private readonly ListingAudit $audit,
    ) {}

    /** @param  list<string>  $ids */
    public function __invoke(VendorShop $shop, array $ids): ChangedListings
    {
        return ($this->change)($shop, $ids, 'resumed', function () use ($shop, $ids) {
            $stopped = $this->listings->ofShop($shop, ($this->tree)())->whereIn('id', $ids)->whereNotNull('stopped_because')->pluck('stopped_because', 'id');

            return function (VendorListing $listing) use ($shop, $stopped): bool {
                if ($stopped->has($listing->id)) {
                    throw ListingException::stopped(ListingStop::from((string) $stopped[$listing->id]));
                }
                if ($listing->paused_at === null) {
                    return false;
                }
                $listing->fill(['paused_at' => null, 'paused_by_id' => null, 'paused_by_name' => null])->save();
                $this->audit->listing('resumed', $shop, $listing, ['paused' => true], ['paused' => false]);

                return true;
            };
        });
    }
}

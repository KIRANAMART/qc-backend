<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Partners\Contracts\VendorShop;
use Closure;

/** Changes one or many listings of a vendor. One that can't be changed does not stop the others. */
final class ChangeListings
{
    public function __construct(
        private readonly VendorTransaction $transaction,
        private readonly RecordListingChange $event,
    ) {}

    /**
     * @param  list<string>  $ids
     * @param  'paused'|'resumed'|'removed'  $change
     * @param  Closure(): (Closure(VendorListing): bool)  $prepare  runs once inside the transaction; what it returns is called for
     *                                                              each listing, answers false when there was nothing to change, and throws a ListingException before it saves anything
     */
    public function __invoke(VendorShop $shop, array $ids, string $change, Closure $prepare): ChangedListings
    {
        return $this->transaction->run($shop->id, function () use ($shop, $ids, $change, $prepare): ChangedListings {
            $listings = VendorListing::query()->where('vendor_id', $shop->id)->whereKey($ids)->get()->keyBy('id');
            $apply = $prepare();

            $done = $changed = $failed = [];
            foreach (array_values(array_unique($ids)) as $id) {
                try {
                    $listing = $listings->get($id) ?? throw ListingException::notFound();
                    if ($apply($listing)) {
                        $changed[] = $listing;
                    }
                    $done[] = $id;
                } catch (ListingException $problem) {
                    $failed[$id] = $problem;
                }
            }
            ($this->event)($shop->id, $change, $changed);

            return new ChangedListings($done, $failed);
        });
    }
}

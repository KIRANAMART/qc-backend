<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Partners\Contracts\CleansUpRemovedLocation;
use App\Modules\Partners\Contracts\FindsVendorShops;

/** The vendor removed a location (Partners module, same transaction): its listings go with it. Open orders were checked there. */
final class RemoveListingsOfLocation implements CleansUpRemovedLocation
{
    public function __construct(
        private readonly VendorTransaction $transaction,
        private readonly FindsVendorShops $shops,
        private readonly RecordListingChange $event,
        private readonly ListingAudit $audit,
    ) {}

    public function locationRemoved(string $vendorId, string $locationId): void
    {
        $this->transaction->run($vendorId, function () use ($vendorId, $locationId): void {
            $gone = VendorListing::query()->where('vendor_id', $vendorId)->where('location_id', $locationId)->orderBy('id')->get();
            if ($gone->isEmpty()) {
                return;
            }

            VendorListing::query()->where('vendor_id', $vendorId)->where('location_id', $locationId)->delete();
            ($this->event)($vendorId, 'removed', $gone);
            $this->audit->record('vendor_listing.removed_with_location', 'vendor_location', $locationId, $this->shops->byIds([$vendorId])[$vendorId],
                before: ['listings' => $gone->count()], after: ['listings' => 0]);
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Contracts\Events\VendorListingsChanged;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Support\Outbox\RecordOutboxEvent;

/** vendor_listings_changed for the other modules. Call it inside the transaction of the change. */
final class RecordListingChange
{
    /** Keeps a message well below the 256 KB of SQS. */
    private const PER_EVENT = 500;

    public function __construct(private readonly RecordOutboxEvent $outbox) {}

    /**
     * @param  'added'|'paused'|'resumed'|'removed'  $change
     * @param  iterable<VendorListing>  $listings
     */
    public function __invoke(string $vendorId, string $change, iterable $listings): void
    {
        $rows = [];
        foreach ($listings as $listing) {
            $rows[] = ['id' => $listing->id, 'location_id' => $listing->location_id, 'pack_size_id' => $listing->variant_id];
        }
        foreach (array_chunk($rows, self::PER_EVENT) as $some) {
            $this->outbox->handle(new VendorListingsChanged($vendorId, $change, $some));
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Contracts\Events\VendorListingsChanged;
use App\Modules\Catalog\Contracts\Listings\FollowsListings;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Support\Outbox\RecordOutboxEvent;
use Illuminate\Container\Attributes\Tag;

/** vendor_listings_changed for the other modules, and the ones that must follow at once. Call it inside the transaction of the change. */
final class RecordListingChange
{
    /** Keeps a message well below the 256 KB of SQS. */
    private const PER_EVENT = 500;

    /** @param  iterable<FollowsListings>  $followers */
    public function __construct(
        private readonly RecordOutboxEvent $outbox,
        #[Tag(FollowsListings::class)]
        private readonly iterable $followers,
    ) {}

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
        if ($rows === [] || ! in_array($change, ['added', 'removed'], true)) {
            return;
        }
        foreach ($this->followers as $follower) {
            $change === 'added'
                ? $follower->listingsAdded($vendorId, array_column($rows, 'id'))
                : $follower->listingsRemoved($vendorId, array_column($rows, 'id'));
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\Events;

use App\Support\Outbox\OutboxEvent;

/**
 * Listings of a vendor were added, paused, resumed or removed. After "removed" the ids are gone for good: delete the price
 * and stock that belong to them. Adding the same pack size again makes a new id.
 */
final readonly class VendorListingsChanged implements OutboxEvent
{
    public const TYPE = 'catalog.vendor_listings_changed.v1';

    /**
     * @param  'added'|'paused'|'resumed'|'removed'  $change
     * @param  list<array{id: string, location_id: string|null, pack_size_id: string}>  $listings
     */
    public function __construct(
        public string $vendorId,
        public string $change,
        public array $listings,
    ) {}

    public function type(): string
    {
        return self::TYPE;
    }

    /** @return array{vendor_id: string, change: string, listings: list<array{id: string, location_id: string|null, pack_size_id: string}>} */
    public function payload(): array
    {
        return ['vendor_id' => $this->vendorId, 'change' => $this->change, 'listings' => $this->listings];
    }
}

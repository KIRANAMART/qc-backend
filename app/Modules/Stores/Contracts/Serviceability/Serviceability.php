<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Serviceability;

use DateTimeImmutable;

/**
 * Answer of ChecksServiceability. Build it with the named constructors.
 *
 * Two answers in one, because they are independent (decision D12): serviceable, reason, store and the rest are
 * about our own dark stores. vendorLocations are the vendors that deliver there, also where no dark store does.
 */
final readonly class Serviceability
{
    private function __construct(
        /** An order from our own store to this place is possible right now. */
        public bool $serviceable,
        /** Null when serviceable. */
        public ?ServiceabilityReason $reason,
        /** Set when serviceable or closed: carts and prices belong to this store. */
        public ?ServiceableStore $store,
        /** Null when no city is near. */
        public ?NearestCity $city,
        /** Only when serviceable. */
        public ?int $etaMinutes = null,
        /** Only when closed; null when staff switched the store off, then nobody knows yet. */
        public ?DateTimeImmutable $nextOpeningAt = null,
        /** Holiday of today, for "Closed for Diwali". */
        public ?string $closureName = null,
        /** @var list<ServiceableVendorLocation> open now first, then the nearest; can be filled for every reason */
        public array $vendorLocations = [],
    ) {}

    /** @param  list<ServiceableVendorLocation>  $vendorLocations */
    public function withVendorLocations(array $vendorLocations): self
    {
        return new self($this->serviceable, $this->reason, $this->store, $this->city, $this->etaMinutes,
            $this->nextOpeningAt, $this->closureName, $vendorLocations);
    }

    public static function open(ServiceableStore $store, NearestCity $city, int $etaMinutes): self
    {
        return new self(true, null, $store, $city, etaMinutes: $etaMinutes);
    }

    public static function closed(ServiceableStore $store, NearestCity $city, ?DateTimeImmutable $nextOpeningAt, ?string $closureName): self
    {
        return new self(false, ServiceabilityReason::Closed, $store, $city, nextOpeningAt: $nextOpeningAt, closureName: $closureName);
    }

    public static function comingSoon(NearestCity $city): self
    {
        return new self(false, ServiceabilityReason::ComingSoon, null, $city);
    }

    public static function outside(?NearestCity $city): self
    {
        return new self(false, ServiceabilityReason::Outside, null, $city);
    }
}

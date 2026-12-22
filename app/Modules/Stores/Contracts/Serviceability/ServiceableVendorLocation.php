<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Serviceability;

use DateTimeImmutable;

/** A shop of a vendor that delivers to a place (KAN-317). */
final readonly class ServiceableVendorLocation
{
    public function __construct(
        public string $id,
        public string $vendorId,
        /** What customers see. The location's own name is for the vendor's staff and riders. */
        public string $shopName,
        public string $cityId,
        /** The vendor's own promise, from order to door. */
        public int $deliveryMinutes,
        /** Within its hours and no closed day today. */
        public bool $openNow,
        /** Only while it is not open now. */
        public ?DateTimeImmutable $nextOpeningAt = null,
        /** Closed day of today, for "Closed for Diwali". */
        public ?string $closureName = null,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Locations;

use App\Modules\Partners\Domain\Models\VendorLocation;

/** A location as its vendor sees it. */
final readonly class LocationView
{
    public function __construct(
        public VendorLocation $location,
        /** False for a vendor with stock in our dark stores: only address, contact and pin count. */
        public bool $takesOrders,
        public int $openOrders,
        /** The signed-in user used the switch last. */
        public bool $switchedByMe,
    ) {}
}

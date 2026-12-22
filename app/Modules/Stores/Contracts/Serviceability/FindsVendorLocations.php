<?php

declare(strict_types=1);

namespace App\Modules\Stores\Contracts\Serviceability;

/**
 * Vendor locations that deliver to a place. The Partners module answers (KAN-317). Other modules don't call this:
 * they ask ChecksServiceability, which also leaves out cities that are not live.
 */
interface FindsVendorLocations
{
    /**
     * Only locations that are switched on, of active vendors that sell from their own shops, with the place inside
     * their delivery circle.
     *
     * @return list<ServiceableVendorLocation> open now first, then the nearest
     */
    public function deliveringTo(float $latitude, float $longitude): array;
}

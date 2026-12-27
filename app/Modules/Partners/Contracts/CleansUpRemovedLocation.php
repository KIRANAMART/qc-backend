<?php

declare(strict_types=1);

namespace App\Modules\Partners\Contracts;

/**
 * A vendor removes one of its locations. Modules with data of that location delete it here, inside the same transaction, so
 * nothing is left behind. Tag the class with this interface in the service provider (Catalog does, KAN-371).
 */
interface CleansUpRemovedLocation
{
    public function locationRemoved(string $vendorId, string $locationId): void;
}

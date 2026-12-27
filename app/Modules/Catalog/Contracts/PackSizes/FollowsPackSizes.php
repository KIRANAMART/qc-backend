<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\PackSizes;

/**
 * Told in the same transaction when something changes that prices depend on: a new or changed product (MRP, status, brand,
 * category), another price rule of a brand, or a category that moved. Tag the class with this interface in the service
 * provider. An MRP that goes down must never leave a price above it, so an event would come too late (KAN-441).
 */
interface FollowsPackSizes
{
    /** @param  list<string>  $packSizeIds */
    public function packSizesChanged(array $packSizeIds): void;
}

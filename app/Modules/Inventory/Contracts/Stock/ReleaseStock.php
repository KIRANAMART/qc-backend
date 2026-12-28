<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Stock;

/**
 * For Orders (KAN-86): the order is cancelled, or its payment failed for good. What is not packed can be sold again. Safe to call
 * twice, and for orders without a reservation. Call it inside the DB transaction of the cancellation.
 */
interface ReleaseStock
{
    /** @return bool true when pieces became free just now */
    public function release(string $orderId): bool;
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Reservations;

use App\Modules\Inventory\Domain\Models\StockReservation;

/** First the reservation, then its stock items. So two calls about one order wait for each other and never block each other. */
final class LockReservation
{
    /** Inside a transaction. Null = this order never reserved anything. */
    public function __invoke(string $orderId): ?StockReservation
    {
        return StockReservation::query()->where('order_id', $orderId)->lockForUpdate()->first();
    }
}

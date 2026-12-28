<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Reservations;

use App\Modules\Inventory\Contracts\Stock\ReleaseStock;
use App\Modules\Inventory\Domain\Enums\ReservationStatus;
use Illuminate\Support\Facades\DB;

final class ReleaseReservation implements ReleaseStock
{
    public function __construct(
        private readonly LockReservation $lock,
        private readonly FreeReservation $free,
    ) {}

    public function release(string $orderId): bool
    {
        return DB::transaction(function () use ($orderId): bool {
            $reservation = ($this->lock)($orderId);
            if ($reservation === null || $reservation->status === ReservationStatus::Released || $reservation->status === ReservationStatus::Packed) {
                return false;
            }

            // Also an expired one: a late payment must not bring back an order that is cancelled.
            return ($this->free)($reservation, ReservationStatus::Released);
        });
    }
}

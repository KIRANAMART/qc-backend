<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Reservations;

use App\Modules\Inventory\Domain\Enums\ReservationStatus;
use App\Modules\Inventory\Domain\Models\StockReservation;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Every minute: orders that nobody paid in time give their pieces back. */
final class ReleaseUnpaid
{
    public function __construct(
        private readonly LockReservation $lock,
        private readonly FreeReservation $free,
    ) {}

    /** @return int orders whose pieces are free again */
    public function __invoke(): int
    {
        $released = 0;
        foreach (StockReservation::query()->where('status', ReservationStatus::Held)->where('expires_at', '<=', now())->orderBy('expires_at')->pluck('order_id') as $orderId) {
            try {
                $released += DB::transaction(function () use ($orderId): int {
                    $reservation = ($this->lock)($orderId);
                    // Paid or cancelled while we waited for the lock.
                    if ($reservation === null || $reservation->status !== ReservationStatus::Held) {
                        return 0;
                    }
                    ($this->free)($reservation, ReservationStatus::Expired);

                    return 1;
                });
            } catch (Throwable $e) {
                // One broken order must not hold back the pieces of all the others.
                report($e);
            }
        }

        return $released;
    }
}

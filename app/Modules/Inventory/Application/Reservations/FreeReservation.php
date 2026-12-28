<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Reservations;

use App\Modules\Inventory\Application\Stock\StockChange;
use App\Modules\Inventory\Domain\Enums\ReservationStatus;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\Models\StockReservation;
use App\Modules\Inventory\Domain\Models\StockReservationLine;

/** Ends a reservation: everything it still holds can be sold again. */
final class FreeReservation
{
    public function __construct(private readonly ChangePromised $change) {}

    /** Inside a transaction, with the reservation locked. */
    public function __invoke(StockReservation $reservation, ReservationStatus $status): bool
    {
        $lines = array_values($reservation->lines->filter(fn (StockReservationLine $line): bool => $line->held > 0)->all());
        ($this->change)($lines, fn (StockItem $item, StockReservationLine $line): StockChange => StockChange::free($item, $line->held));
        $reservation->lines()->update(['held' => 0]);
        $reservation->fill(['status' => $status, 'expires_at' => null, 'ended_at' => now()])->save();

        return $lines !== [];
    }
}

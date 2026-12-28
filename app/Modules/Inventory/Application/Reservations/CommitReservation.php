<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Reservations;

use App\Modules\Inventory\Application\Alerts\ForgetBoughtAlerts;
use App\Modules\Inventory\Contracts\Stock\CommitStock;
use App\Modules\Inventory\Contracts\Stock\StockLine;
use App\Modules\Inventory\Contracts\Stock\StockReservationEnded;
use App\Modules\Inventory\Domain\Enums\ReservationStatus;
use App\Modules\Inventory\Domain\Models\StockReservationLine;
use Illuminate\Support\Facades\DB;
use LogicException;

/** The pieces stay reserved, without an end. If stock should go down here instead of at packing, see docs/stock.md. */
final class CommitReservation implements CommitStock
{
    public function __construct(
        private readonly LockReservation $lock,
        private readonly HoldPieces $hold,
        private readonly ForgetBoughtAlerts $alerts,
    ) {}

    public function commit(string $orderId): void
    {
        DB::transaction(function () use ($orderId): void {
            $reservation = ($this->lock)($orderId) ?? throw new LogicException("Order {$orderId} never reserved anything.");
            if ($reservation->status === ReservationStatus::Released) {
                throw new StockReservationEnded;
            }
            if ($reservation->status === ReservationStatus::Committed || $reservation->status === ReservationStatus::Packed) {
                return;
            }
            if ($reservation->status === ReservationStatus::Expired) {
                /** @var non-empty-list<StockLine> $lines */
                $lines = array_values($reservation->lines->map(fn (StockReservationLine $line) => $line->asOrdered())->all());
                ($this->hold)($reservation, $lines);
            }
            $reservation->fill(['status' => ReservationStatus::Committed, 'expires_at' => null, 'committed_at' => now(), 'ended_at' => null])->save();
            ($this->alerts)($reservation->customer_id, array_values($reservation->lines()->pluck('pack_size_id')->unique()->all()));
        });
    }
}

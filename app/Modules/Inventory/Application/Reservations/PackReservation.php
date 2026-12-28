<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Reservations;

use App\Modules\Inventory\Application\Stock\MovementSource;
use App\Modules\Inventory\Application\Stock\StockChange;
use App\Modules\Inventory\Contracts\Stock\PackStock;
use App\Modules\Inventory\Contracts\Stock\StockLine;
use App\Modules\Inventory\Domain\Enums\MovementType;
use App\Modules\Inventory\Domain\Enums\ReservationStatus;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\Models\StockReservation;
use App\Modules\Inventory\Domain\Models\StockReservationLine;
use Illuminate\Support\Facades\DB;
use LogicException;

/** The only place where goods of an order leave the stock (docs/stock.md, not confirmed). */
final class PackReservation implements PackStock
{
    public function __construct(
        private readonly LockReservation $lock,
        private readonly ChangePromised $change,
    ) {}

    public function pack(string $orderId, array $packed, ?string $actorId = null, ?string $actorName = null): void
    {
        DB::transaction(function () use ($orderId, $packed, $actorId, $actorName): void {
            $reservation = ($this->lock)($orderId);
            if ($reservation === null || ! in_array($reservation->status, [ReservationStatus::Committed, ReservationStatus::Packed], true)) {
                throw new LogicException("Order {$orderId} is not confirmed, so it can't be packed.");
            }
            $lines = self::newlyPacked($reservation, $packed);
            if ($lines === []) {
                return;
            }
            $source = new MovementSource(MovementType::Sale, 'order', $reservation->order_id, $reservation->order_number, $actorId, $actorName);
            ($this->change)($lines, fn (StockItem $item, StockReservationLine $line): StockChange => $line->packed > 0
                ? StockChange::move($item, -$line->packed, $source, freed: $line->held)
                : StockChange::free($item, $line->held));
            foreach ($lines as $line) {
                $line->fill(['held' => 0])->save();
            }
            if ($reservation->lines()->whereNull('packed')->doesntExist()) {
                $reservation->fill(['status' => ReservationStatus::Packed, 'ended_at' => now()])->save();
            }
        });
    }

    /**
     * @param  list<StockLine>  $packed
     * @return list<StockReservationLine> with the pieces filled in, not saved yet
     */
    private static function newlyPacked(StockReservation $reservation, array $packed): array
    {
        $lines = $reservation->lines->keyBy(fn (StockReservationLine $line): string => $line->asOrdered()->key());
        $new = [];
        foreach ($packed as $bag) {
            $line = $lines->get($bag->key());
            if ($line === null || $bag->quantity > $line->quantity || ($line->packed !== null && $line->packed !== $bag->quantity)) {
                throw new LogicException("Order {$reservation->order_number} has no such line, fewer pieces of it, or it was packed with another number.");
            }
            if ($line->packed === null) {
                $new[] = $line->fill(['packed' => $bag->quantity]);
            }
        }

        return $new;
    }
}

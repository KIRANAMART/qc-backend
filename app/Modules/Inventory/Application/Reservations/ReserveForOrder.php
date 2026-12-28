<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Reservations;

use App\Modules\Inventory\Contracts\Stock\ReserveStock;
use App\Modules\Inventory\Contracts\Stock\StockLine;
use App\Modules\Inventory\Contracts\Stock\StockOrder;
use App\Modules\Inventory\Contracts\Stock\StockReservation as Reserved;
use App\Modules\Inventory\Contracts\Stock\StockReservationEnded;
use App\Modules\Inventory\Domain\Enums\ReservationStatus;
use App\Modules\Inventory\Domain\Models\StockReservation;
use App\Modules\Inventory\Domain\Models\StockReservationLine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;

final class ReserveForOrder implements ReserveStock
{
    public function __construct(
        private readonly LockReservation $lock,
        private readonly HoldPieces $hold,
    ) {}

    public function reserve(StockOrder $order): Reserved
    {
        $lines = self::addUp($order->lines);

        return DB::transaction(function () use ($order, $lines): Reserved {
            $now = now();
            $new = ['status' => ReservationStatus::Held, 'reserved_at' => $now, 'expires_at' => $now->copy()->addMinutes((int) config('inventory.orders.hold_minutes')), 'ended_at' => null];
            // Two calls for the same order at once: the second one waits here and then finds the first.
            $isNew = StockReservation::query()->insertOrIgnore([
                'id' => strtolower((string) Str::ulid()), 'order_id' => $order->orderId, 'order_number' => $order->orderNumber, 'customer_id' => $order->customerId, ...$new, 'status' => ReservationStatus::Held->value,
            ]) === 1;
            $reservation = ($this->lock)($order->orderId) ?? throw new LogicException('The reservation was saved a moment ago.');
            if ($reservation->status === ReservationStatus::Released) {
                throw new StockReservationEnded;
            }
            if (! $isNew && $reservation->status !== ReservationStatus::Expired) {
                return self::again($reservation, $lines);
            }
            ($this->hold)($reservation, $lines);
            $reservation->fill($new)->save();

            return new Reserved($order->orderId, $reservation->expires_at?->toDateTimeImmutable());
        });
    }

    /** @param  non-empty-list<StockLine>  $lines */
    private static function again(StockReservation $reservation, array $lines): Reserved
    {
        $wanted = array_column(array_map(fn (StockLine $line): array => [$line->key(), $line->quantity], $lines), 1, 0);
        $kept = $reservation->lines->mapWithKeys(fn (StockReservationLine $line): array => [$line->asOrdered()->key() => $line->quantity])->all();
        ksort($wanted);
        ksort($kept);
        if ($wanted !== $kept) {
            throw new LogicException("Order {$reservation->order_number} has reserved other items already. Release it and place a new order.");
        }

        return new Reserved($reservation->order_id, $reservation->expires_at?->toDateTimeImmutable());
    }

    /**
     * @param  non-empty-list<StockLine>  $lines
     * @return non-empty-list<StockLine>
     */
    private static function addUp(array $lines): array
    {
        $sum = [];
        foreach ($lines as $line) {
            if ($line->quantity === 0) {
                throw new InvalidArgumentException('Reserve at least one piece of each line.');
            }
            $sum[$line->key()] = new StockLine($line->packSizeId, $line->listingId, $line->storeId, $line->quantity + ($sum[$line->key()]->quantity ?? 0));
        }

        return array_values($sum);
    }
}

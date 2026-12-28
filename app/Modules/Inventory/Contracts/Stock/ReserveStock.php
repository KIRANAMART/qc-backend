<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Stock;

/**
 * For Orders (KAN-86): keeps the pieces while the customer pays, 15 minutes (docs/availability.md). All lines or nothing.
 *
 * Call it when the order is placed and before any money is asked for, inside the DB transaction of the order: if the order
 * fails, the pieces are free again. ReserveCoupon comes after it. Safe to call twice for the same order with the same lines:
 * the time does not start again.
 */
interface ReserveStock
{
    /**
     * @throws StockRefused with every line that is short, so the customer can decide once
     * @throws StockReservationEnded the order was cancelled
     */
    public function reserve(StockOrder $order): StockReservation;
}

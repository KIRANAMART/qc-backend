<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Stock;

/**
 * For Orders (KAN-86): the order is confirmed, because it is paid or paid on delivery. From now on its pieces have no end. They
 * leave the stock when the order is packed (PackStock), not here (not confirmed, docs/stock.md).
 *
 * Call it inside the DB transaction that confirms the order. Safe to call twice.
 */
interface CommitStock
{
    /**
     * A payment can arrive after the 15 minutes. Then the pieces are taken once more, if they are still there.
     *
     * @throws StockRefused too late and sold to others: cancel the order and give the money back
     * @throws StockReservationEnded the order was cancelled
     */
    public function commit(string $orderId): void;
}

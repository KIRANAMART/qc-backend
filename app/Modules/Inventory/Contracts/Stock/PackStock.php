<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Stock;

/**
 * For Orders (KAN-86): goods of a confirmed order leave the shelf. Each seller can pack its lines on its own.
 *
 * Call it inside the DB transaction that marks them as packed. Safe to call twice with the same numbers.
 */
interface PackStock
{
    /**
     * What is missing of a line is free for others again. Pieces that are not on the shelf at all need a stock adjustment too.
     *
     * @param  list<StockLine>  $packed  what is really in the bag, 0 = nothing of this line; lines that are left out wait
     * @param  string|null  $actorId  who packed, for the ledger; null = the system
     */
    public function pack(string $orderId, array $packed, ?string $actorId = null, ?string $actorName = null): void;
}

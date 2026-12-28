<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Stock;

/** What a customer can get of one line right now. */
final readonly class AvailableLine
{
    public function __construct(
        public StockLine $line,
        /** Pieces for sale. Only for the server: customers never see a number above "Only X left". */
        public int $available,
        /** The most that one order can have: the stock or the limit per order, whatever is lower. */
        public int $most,
    ) {}

    public function isEnough(): bool
    {
        return $this->line->quantity <= $this->most;
    }
}

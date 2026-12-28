<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Stock;

/** A line that can't be had as the customer wants it. */
final readonly class ShortLine
{
    public function __construct(
        public StockLine $line,
        /** So many the order can have, 0 = sold out. */
        public int $most,
        /** There are more, but one order can't have them. */
        public bool $overLimit = false,
    ) {}

    /** @return 'sold_out'|'not_enough_stock'|'over_limit' */
    public function reason(): string
    {
        return match (true) {
            $this->most === 0 => 'sold_out',
            $this->overLimit => 'over_limit',
            default => 'not_enough_stock',
        };
    }
}

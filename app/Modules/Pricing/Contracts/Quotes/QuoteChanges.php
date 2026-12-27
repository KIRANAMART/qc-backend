<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Quotes;

/** What changed since the customer saw the bill last. Only prices and fees: what they did to the cart is no news to them. */
final readonly class QuoteChanges
{
    /** @param  list<QuoteChange>  $changes  higher fees, higher prices, then lower ones; the largest difference first */
    public function __construct(
        public array $changes,
        /** This cart with the old prices and fees. */
        public int $toPayBeforePaise,
        /** Something costs more. Don't go on before the customer said yes. */
        public bool $needsYes,
    ) {}
}

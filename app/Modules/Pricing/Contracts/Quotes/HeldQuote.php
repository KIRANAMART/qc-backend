<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Quotes;

use DateTimeImmutable;

/** A bill that is kept for the checkout. */
final readonly class HeldQuote
{
    public function __construct(
        public string $id,
        public PriceQuote $quote,
        public DateTimeImmutable $expiresAt,
    ) {}
}

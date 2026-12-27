<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Contracts\Cod;

final readonly class CashOnDelivery
{
    public function __construct(
        public bool $enabled,
        public int $maxOrderPaise,
    ) {}

    /** @param  int  $toPayPaise  the whole bill, with fees and after a coupon */
    public function allows(int $toPayPaise): bool
    {
        return $this->enabled && $toPayPaise <= $this->maxOrderPaise;
    }
}

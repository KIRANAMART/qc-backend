<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons\Usage;

final readonly class UsageNumbers
{
    public function __construct(
        /** Orders that count. The two sums are of these. */
        public int $orders,
        public int $discountPaise,
        /** Before the coupon and without fees. */
        public int $itemTotalPaise,
        /** Cancelled orders. */
        public int $givenBack,
    ) {}

    public function plus(self $other): self
    {
        return new self($this->orders + $other->orders, $this->discountPaise + $other->discountPaise, $this->itemTotalPaise + $other->itemTotalPaise, $this->givenBack + $other->givenBack);
    }

    /** In whole rupees. Null without orders. */
    public function averageItemTotalPaise(): ?int
    {
        return $this->orders === 0 ? null : (int) round($this->itemTotalPaise / $this->orders / 100) * 100;
    }
}

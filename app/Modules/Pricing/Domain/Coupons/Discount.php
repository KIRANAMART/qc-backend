<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Coupons;

use App\Modules\Pricing\Domain\Enums\CouponType;

/** What a coupon takes off the item total. It never lowers fees. */
final readonly class Discount
{
    private const RUPEE = 100;

    public function __construct(
        public CouponType $type,
        /** Flat: paise. Percent: whole percent. */
        public int $value,
        /** Percent only: the largest discount. */
        public ?int $maxPaise,
        public int $minOrderPaise,
    ) {}

    /** A percentage is rounded down to whole rupees, then the maximum counts. 0 when the item total is too small. */
    public function on(int $itemTotalPaise): int
    {
        if ($itemTotalPaise < $this->neededPaise()) {
            return 0;
        }
        if ($this->type === CouponType::Flat) {
            return min($this->value, $itemTotalPaise);
        }

        return min($this->maxPaise ?? $itemTotalPaise, intdiv($itemTotalPaise * $this->value, 100 * self::RUPEE) * self::RUPEE);
    }

    /** The minimum of the coupon. For a percentage at least so much that it gives one rupee, so nobody loses a use for ₹0. */
    public function neededPaise(): int
    {
        return $this->type === CouponType::Flat ? $this->minOrderPaise : max($this->minOrderPaise, (int) ceil(100 * self::RUPEE / $this->value));
    }
}

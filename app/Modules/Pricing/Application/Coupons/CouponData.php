<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Modules\Pricing\Domain\Coupons\Discount;
use App\Modules\Pricing\Domain\Enums\CouponType;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use App\Modules\Pricing\Domain\Models\Coupon;
use DateTimeImmutable;

/** The coupon form. Two of them are == when they have the same values. */
final readonly class CouponData
{
    /**
     * @param  DateTimeImmutable  $endsAt  the last second it works
     * @param  list<string>  $placeIds  cities or stores, sorted; empty for all cities
     */
    public function __construct(
        public string $code,
        public Discount $discount,
        public DateTimeImmutable $startsAt,
        public DateTimeImmutable $endsAt,
        public ?int $totalLimit,
        public ?int $perCustomerLimit,
        public RuleScope $scope,
        public array $placeIds,
        public bool $listed,
        public ?string $staffNote,
    ) {}

    public static function of(Coupon $coupon): self
    {
        return new self($coupon->code, $coupon->discount(), $coupon->starts_at, $coupon->ends_at, $coupon->total_limit, $coupon->per_customer_limit,
            $coupon->scope_type, $coupon->placeIds(), $coupon->is_listed, $coupon->staff_note);
    }

    /** @return array<string, mixed> columns of the coupons table */
    public function columns(): array
    {
        $flat = $this->discount->type === CouponType::Flat;

        return [
            'code' => $this->code,
            'type' => $this->discount->type,
            'amount_paise' => $flat ? $this->discount->value : null,
            'percent' => $flat ? null : $this->discount->value,
            'max_discount_paise' => $this->discount->maxPaise,
            'min_order_paise' => $this->discount->minOrderPaise,
            'starts_at' => $this->startsAt,
            'ends_at' => $this->endsAt,
            'total_limit' => $this->totalLimit,
            'per_customer_limit' => $this->perCustomerLimit,
            'scope_type' => $this->scope,
            'is_listed' => $this->listed,
            'staff_note' => $this->staffNote,
        ];
    }

    /** After the first use these stay, so every line of the report means the same coupon. */
    public function sameOffer(self $other): bool
    {
        return $this->code === $other->code && $this->discount == $other->discount && $this->startsAt == $other->startsAt;
    }
}

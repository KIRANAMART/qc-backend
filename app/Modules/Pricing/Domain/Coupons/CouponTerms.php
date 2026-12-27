<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Domain\Coupons;

use App\Modules\Pricing\Contracts\Coupons\CouponProblem;
use App\Modules\Pricing\Contracts\Coupons\CouponProblemCode;
use App\Modules\Pricing\Domain\Enums\CouponStatus;
use App\Modules\Pricing\Domain\Enums\RuleScope;
use DateTimeImmutable;

/**
 * The rules of one coupon. Only this class decides if a coupon works: for the list and the check in the cart, for the bill and
 * when the order is placed.
 */
final readonly class CouponTerms
{
    /**
     * @param  DateTimeImmutable  $endsAt  the last second it works
     * @param  int|null  $totalLimit  null = no limit, like $perCustomerLimit
     * @param  int  $used  orders that hold a use now
     * @param  list<string>  $placeIds  cities or stores; empty for all cities
     */
    public function __construct(
        public Discount $discount,
        public DateTimeImmutable $startsAt,
        public DateTimeImmutable $endsAt,
        public ?int $totalLimit,
        public ?int $perCustomerLimit,
        public int $used,
        public RuleScope $scope,
        public array $placeIds,
        public bool $switchedOff,
    ) {}

    /** The first rule that fails gives the answer. The minimum comes last, because only that one can still solve itself. */
    public function problem(CouponCart $cart, int $usesOfCustomer, DateTimeImmutable $now): ?CouponProblem
    {
        return match (true) {
            $this->switchedOff => new CouponProblem(CouponProblemCode::Inactive),
            $this->startsLater($now) => new CouponProblem(CouponProblemCode::NotStarted, startsAt: $this->startsAt),
            $this->ended($now) => new CouponProblem(CouponProblemCode::Expired, endsAt: $this->endsAt),
            ! $this->worksAt($cart) => new CouponProblem(CouponProblemCode::NotHere),
            $this->usedUp() => new CouponProblem(CouponProblemCode::UsedUp, limit: $this->totalLimit),
            $this->perCustomerLimit !== null && $usesOfCustomer >= $this->perCustomerLimit => new CouponProblem(CouponProblemCode::AlreadyUsed, limit: $this->perCustomerLimit),
            $cart->itemTotalPaise < $this->discount->neededPaise() => new CouponProblem(CouponProblemCode::MinOrder,
                minOrderPaise: $this->discount->neededPaise(), missingPaise: $this->discount->neededPaise() - $cart->itemTotalPaise),
            default => null,
        };
    }

    public function status(DateTimeImmutable $now): CouponStatus
    {
        return match (true) {
            $this->switchedOff => CouponStatus::SwitchedOff,
            $this->ended($now) => CouponStatus::Ended,
            $this->usedUp() => CouponStatus::UsedUp,
            $this->startsLater($now) => CouponStatus::StartsLater,
            default => CouponStatus::Live,
        };
    }

    private function startsLater(DateTimeImmutable $now): bool
    {
        return $now->getTimestamp() < $this->startsAt->getTimestamp();
    }

    private function ended(DateTimeImmutable $now): bool
    {
        return $now->getTimestamp() > $this->endsAt->getTimestamp();
    }

    private function usedUp(): bool
    {
        return $this->totalLimit !== null && $this->used >= $this->totalLimit;
    }

    private function worksAt(CouponCart $cart): bool
    {
        return match ($this->scope) {
            RuleScope::All => true,
            RuleScope::City => in_array($cart->cityId, $this->placeIds, true),
            RuleScope::Store => in_array($cart->storeId, $this->placeIds, true),
        };
    }
}

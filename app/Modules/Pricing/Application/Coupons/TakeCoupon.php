<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Coupons;

use App\Modules\Pricing\Contracts\Coupons\CouponOrder;
use App\Modules\Pricing\Contracts\Coupons\CouponProblem;
use App\Modules\Pricing\Contracts\Coupons\CouponProblemCode;
use App\Modules\Pricing\Contracts\Coupons\CouponRefused;
use App\Modules\Pricing\Contracts\Coupons\ReserveCoupon;
use App\Modules\Pricing\Contracts\Coupons\ReservedCoupon;
use App\Modules\Pricing\Domain\Coupons\CouponCart;
use App\Modules\Pricing\Domain\Coupons\CouponCode;
use App\Modules\Pricing\Domain\Enums\CouponUseStatus;
use App\Modules\Pricing\Domain\Models\Coupon;
use App\Modules\Pricing\Domain\Models\CouponRedemption;
use Illuminate\Support\Facades\DB;
use LogicException;

/** Takes one use of a coupon for an order that is being placed. The row lock on the coupon keeps both limits exact. */
final class TakeCoupon implements ReserveCoupon
{
    public function __construct(private readonly CouponUses $uses) {}

    public function reserve(CouponOrder $order): ReservedCoupon
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Reserve a coupon inside DB::transaction() together with the order.');
        }

        // Everybody who wants this coupon waits here, and then sees the numbers of the one before.
        $coupon = Coupon::query()->where('code', CouponCode::clean($order->code))->lockForUpdate()->first();
        $before = CouponRedemption::query()->where('order_id', $order->orderId)->first();
        if ($before !== null) {
            return $this->again($before, $coupon, $order);
        }

        if ($coupon === null) {
            throw new CouponRefused(new CouponProblem(CouponProblemCode::NotFound));
        }

        $cart = new CouponCart($order->storeId, $order->cityId, $order->itemTotalPaise);
        $problem = $coupon->terms()->problem($cart, $this->uses->ofCustomer($order->customerId, [$coupon->id])[$coupon->id] ?? 0, now()->toImmutable());
        if ($problem !== null) {
            throw new CouponRefused($problem);
        }

        $use = CouponRedemption::query()->create([
            'coupon_id' => $coupon->id, 'order_id' => $order->orderId, 'order_number' => $order->orderNumber, 'customer_id' => $order->customerId,
            'store_id' => $order->storeId, 'city_id' => $order->cityId, 'item_total_paise' => $order->itemTotalPaise,
            'discount_paise' => $coupon->discount()->on($order->itemTotalPaise), 'status' => CouponUseStatus::Counted, 'placed_at' => now(),
        ]);
        $this->uses->add($coupon, 1);

        return new ReservedCoupon($coupon->id, $coupon->code, $use->discount_paise);
    }

    /** The same order once more, for example a repeated request. */
    private function again(CouponRedemption $use, ?Coupon $coupon, CouponOrder $order): ReservedCoupon
    {
        if ($coupon === null || $use->coupon_id !== $coupon->id || $use->status !== CouponUseStatus::Counted) {
            throw new LogicException("Order {$order->orderId} already had a coupon. Another one, or the same after it was given back, needs a new order.");
        }

        return new ReservedCoupon($coupon->id, $coupon->code, $use->discount_paise);
    }
}

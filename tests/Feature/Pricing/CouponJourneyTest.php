<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Pricing\Contracts\Coupons\ReleaseCoupon;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/*
 * KAN-451: one coupon from the admin API through the bill of a customer to the usage report. Orders (KAN-86) and stock (KAN-84) are
 * stand-ins: the order is placed through the contract that Orders will call, with the item total of the bill.
 */

require_once __DIR__.'/../../Support/quotes.php';

uses(RefreshDatabase::class);

it('goes from the admin form through the bill to the usage report', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 12:00', 'Asia/Kolkata'));
    realPrices();
    $store = ourStore();
    $atta = sold($store, 'Atta', 10900);
    [$neha, $ravi, $asha] = Customer::factory()->count(3)->create();
    $bill = function (Customer $customer) use ($store, $atta) {
        visitor($store->location);

        return signedInShopper($customer)->postJson(QUOTES, ['items' => [item($atta, 3)], 'coupon_code' => 'fresh20'])->assertOk();
    };
    $report = fn () => storeStaff('admin')->getJson(COUPONS.'/report')->assertOk();

    $id = storeStaff('admin')->postJson(COUPONS, percentBody(['min_order_paise' => 19900, 'total_limit' => 2, 'per_customer_limit' => 1]))->assertCreated()->json('data.id');

    // 20% of ₹327, rounded down. Delivery is free from ₹199, handling costs ₹5.
    $quote = $bill($neha)->assertJsonPath('data.coupon.works', true)->assertJsonPath('data.bill.coupon_discount_paise', 6500)->assertJsonPath('data.bill.to_pay_paise', 26700)->json('data.bill');
    // Looking at a bill uses nothing.
    $report()->assertJsonPath('data.total.orders', 0);

    $order = couponOrder('FRESH20', $neha, $store, $quote['item_total_paise']);
    expect(placeWithCoupon($order)->discountPaise)->toBe($quote['coupon_discount_paise']);
    $report()->assertJsonPath('data.coupons.0.coupon.id', $id)
        ->assertJsonPath('data.total', ['orders' => 1, 'discount_paise' => 6500, 'item_total_paise' => 32700, 'average_item_total_paise' => 32700, 'given_back' => 0]);
    $bill($neha)->assertJsonPath('data.coupon.problem.code', 'COUPON_ALREADY_USED')->assertJsonPath('data.bill.to_pay_paise', 33200);

    placeWithCoupon(couponOrder('FRESH20', $ravi, $store, 32700));
    $bill($asha)->assertJsonPath('data.coupon.problem.code', 'COUPON_USED_UP')->assertJsonPath('data.bill.coupon_discount_paise', 0);
    $report()->assertJsonPath('data.total.orders', 2)->assertJsonPath('data.total.discount_paise', 13000);

    // Neha's order is cancelled: her use is free for Asha.
    DB::transaction(fn (): bool => app(ReleaseCoupon::class)->release($order->orderId));
    $bill($asha)->assertJsonPath('data.coupon.works', true);
    $report()->assertJsonPath('data.total.orders', 1)->assertJsonPath('data.total.given_back', 1);
});

<?php

declare(strict_types=1);

use App\Modules\Pricing\Contracts\Quotes\FeeTable;
use App\Modules\Pricing\Domain\Coupons\Discount;
use App\Modules\Pricing\Domain\Enums\CouponType;
use App\Modules\Pricing\Domain\Quotes\BillCalculator;

/*
 * KAN-479: the arithmetic of the bill. Everything is whole paise.
 */

require_once __DIR__.'/../../Support/quotes.php';

it('takes the fees of the step', function (int $items, int $delivery, int $smallCart, ?int $freeMissing, int $smallMissing): void {
    $bill = BillCalculator::bill($items, $items, 0, firstFees());

    expect([$bill->deliveryFeePaise, $bill->smallCartFeePaise, $bill->handlingFeePaise, $bill->freeDeliveryMissingPaise, $bill->smallCartMissingPaise])
        ->toBe([$delivery, $smallCart, 500, $freeMissing, $smallMissing])
        ->and($bill->toPayPaise)->toBe($items + $delivery + $smallCart + 500);
})->with([
    'the example of the wireframe: 80 becomes 130' => [8000, 2500, 2000, 11900, 1900],
    'one paisa' => [1, 2500, 2000, 19899, 9899],
    'one paisa below the step' => [9899, 2500, 2000, 10001, 1],
    'exactly the step' => [9900, 1500, 0, 10000, 0],
    'one paisa below free' => [19899, 1500, 0, 1, 0],
    'exactly free' => [19900, 0, 0, 0, 0],
    'far above' => [500000, 0, 0, 0, 0],
]);

it('charges what staff set: never free, and fees that are off', function (): void {
    $fees = new FeeTable([['from_paise' => 0, 'fee_paise' => 1500]], null, null, 0);
    $bill = BillCalculator::bill(100000, 100000, 0, $fees);

    expect([$bill->deliveryFeePaise, $bill->smallCartFeePaise, $bill->handlingFeePaise, $bill->toPayPaise, $bill->freeDeliveryMissingPaise])->toBe([1500, 0, 0, 101500, null])
        ->and(BillCalculator::bill(100, 100, 0, $fees)->smallCartMissingPaise)->toBe(0);
});

it('decides the fees by the item total before the coupon', function (): void {
    $bill = BillCalculator::bill(21900, 24500, 4300, firstFees());

    expect($bill->deliveryFeePaise)->toBe(0)->and($bill->toPayPaise)->toBe(18100)
        // 26 off MRP and 43 with the coupon; free delivery is no saving.
        ->and($bill->savingPaise)->toBe(6900);
});

it('caps a coupon, and rounds a percentage down to whole rupees', function (int $percent, int $max, int $items, int $discount): void {
    $coupon = new Discount(CouponType::Percent, $percent, $max, 0);
    $bill = BillCalculator::bill($items, $items, $coupon->on($items), firstFees());

    expect($bill->couponDiscountPaise)->toBe($discount)->and($bill->toPayPaise)->toBe($items - $discount + $bill->deliveryFeePaise + $bill->smallCartFeePaise + 500);
})->with([
    'below the maximum' => [20, 10000, 32700, 6500],
    'above the maximum' => [20, 10000, 90000, 10000],
    'exactly the maximum' => [20, 10000, 50000, 10000],
    'paise in the item total' => [10, 10000, 43555, 4300],
]);

it('never takes off more than the items cost', function (): void {
    $bill = BillCalculator::bill(3000, 3000, 5000, firstFees());

    expect($bill->couponDiscountPaise)->toBe(3000)->and($bill->toPayPaise)->toBe(5000)->and($bill->savingPaise)->toBe(3000);
});

it('keeps every paisa', function (): void {
    // 3 x 43.55 + 7 x 0.01
    $bill = BillCalculator::bill(3 * 4355 + 7, 3 * 4800 + 7, 0, firstFees());

    expect($bill->toPayPaise)->toBe(13072 + 1500 + 500)->and($bill->savingPaise)->toBe(1335);
});

it('asks no fees for an empty cart', function (): void {
    $bill = BillCalculator::bill(0, 0, 0, firstFees());

    expect($bill->toPayPaise)->toBe(0)->and($bill->deliveryFeePaise + $bill->smallCartFeePaise + $bill->handlingFeePaise)->toBe(0)->and($bill->freeDeliveryMissingPaise)->toBe(19900);
});

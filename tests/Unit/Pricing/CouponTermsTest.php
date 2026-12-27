<?php

declare(strict_types=1);

use App\Modules\Pricing\Contracts\Coupons\CouponProblem;
use App\Modules\Pricing\Domain\Coupons\CouponCart;
use App\Modules\Pricing\Domain\Coupons\CouponCode;
use App\Modules\Pricing\Domain\Coupons\CouponTerms;
use App\Modules\Pricing\Domain\Coupons\Discount;
use App\Modules\Pricing\Domain\Enums\CouponStatus;
use App\Modules\Pricing\Domain\Enums\CouponType;
use App\Modules\Pricing\Domain\Enums\RuleScope;

/*
 * KAN-443, KAN-476: every rule of a coupon. ₹50 off from ₹299, from 1 to 31 December 2026, unless a test says something else.
 */

function terms(array $fields = []): CouponTerms
{
    return new CouponTerms(...[
        'discount' => new Discount(CouponType::Flat, 5000, null, 29900),
        'startsAt' => new DateTimeImmutable('2026-12-01T00:00:00+05:30'),
        'endsAt' => new DateTimeImmutable('2026-12-31T23:59:59+05:30'),
        'totalLimit' => null, 'perCustomerLimit' => null, 'used' => 0,
        'scope' => RuleScope::All, 'placeIds' => [], 'switchedOff' => false,
        ...$fields,
    ]);
}

function problemOf(CouponTerms $terms, string $now = '2026-12-15T12:00:00+05:30', int $usesOfCustomer = 0, int $total = 40000, ?string $store = 'store-1', ?string $city = 'city-1'): ?CouponProblem
{
    return $terms->problem(new CouponCart($store, $city, $total), $usesOfCustomer, new DateTimeImmutable($now));
}

it('works when every rule is met', function (): void {
    expect(problemOf(terms()))->toBeNull()->and(terms()->discount->on(40000))->toBe(5000);
});

it('works from its first to its last second', function (string $now, ?string $code): void {
    expect(problemOf(terms(), $now)?->code->value)->toBe($code);
})->with([
    'one second early' => ['2026-11-30T23:59:59+05:30', 'COUPON_NOT_STARTED'],
    'first second' => ['2026-12-01T00:00:00+05:30', null],
    'last second' => ['2026-12-31T23:59:59.900+05:30', null],
    'one second late' => ['2027-01-01T00:00:00+05:30', 'COUPON_EXPIRED'],
]);

it('says when it starts, and when it ended', function (): void {
    expect(problemOf(terms(), '2026-11-01T00:00:00+05:30'))->startsAt->toEqual(new DateTimeImmutable('2026-12-01T00:00:00+05:30'))->endsAt->toBeNull()
        ->and(problemOf(terms(), '2027-02-01T00:00:00+05:30'))->endsAt->toEqual(new DateTimeImmutable('2026-12-31T23:59:59+05:30'))->startsAt->toBeNull();
});

it('needs the minimum, and says how much is missing', function (): void {
    expect(problemOf(terms(), total: 29900))->toBeNull()
        ->and(problemOf(terms(), total: 29899))->code->value->toBe('COUPON_MIN_ORDER')->minOrderPaise->toBe(29900)->missingPaise->toBe(1)
        ->and(terms()->discount->on(29899))->toBe(0);
});

it('stops at the total limit', function (): void {
    expect(problemOf(terms(['totalLimit' => 100, 'used' => 99])))->toBeNull()
        ->and(problemOf(terms(['totalLimit' => 100, 'used' => 100])))->code->value->toBe('COUPON_USED_UP')->limit->toBe(100)
        ->and(problemOf(terms(['used' => 1000000])))->toBeNull();
});

it('stops at the limit of each customer', function (): void {
    expect(problemOf(terms(['perCustomerLimit' => 2]), usesOfCustomer: 1))->toBeNull()
        ->and(problemOf(terms(['perCustomerLimit' => 2]), usesOfCustomer: 2))->code->value->toBe('COUPON_ALREADY_USED')->limit->toBe(2)
        ->and(problemOf(terms(), usesOfCustomer: 50))->toBeNull();
});

it('works only in its cities or stores', function (): void {
    $city = terms(['scope' => RuleScope::City, 'placeIds' => ['city-1', 'city-2']]);
    $store = terms(['scope' => RuleScope::Store, 'placeIds' => ['store-1']]);

    expect(problemOf($city, city: 'city-2', store: null))->toBeNull()
        ->and(problemOf($city, city: 'city-3'))->code->value->toBe('COUPON_NOT_HERE')
        ->and(problemOf($city, city: null, store: null))->code->value->toBe('COUPON_NOT_HERE')
        ->and(problemOf($store))->toBeNull()
        ->and(problemOf($store, store: 'store-2'))->code->value->toBe('COUPON_NOT_HERE')
        // Only vendors deliver there.
        ->and(problemOf($store, store: null))->code->value->toBe('COUPON_NOT_HERE');
});

it('stops when it is switched off', function (): void {
    expect(problemOf(terms(['switchedOff' => true])))->code->value->toBe('COUPON_INACTIVE');
});

it('gives the most useful reason when several rules fail', function (): void {
    $all = ['scope' => RuleScope::City, 'placeIds' => ['city-9'], 'totalLimit' => 1, 'used' => 1, 'perCustomerLimit' => 1];
    $late = '2027-02-01T00:00:00+05:30';

    expect(problemOf(terms(['switchedOff' => true] + $all), $late, 1, 0)?->code->value)->toBe('COUPON_INACTIVE')
        ->and(problemOf(terms($all), $late, 1, 0)?->code->value)->toBe('COUPON_EXPIRED')
        ->and(problemOf(terms($all), usesOfCustomer: 1, total: 0)?->code->value)->toBe('COUPON_NOT_HERE')
        ->and(problemOf(terms(['scope' => RuleScope::All, 'placeIds' => []] + $all), usesOfCustomer: 1, total: 0)?->code->value)->toBe('COUPON_USED_UP')
        ->and(problemOf(terms(['perCustomerLimit' => 1]), usesOfCustomer: 1, total: 0)?->code->value)->toBe('COUPON_ALREADY_USED');
});

it('rounds a percentage down to whole rupees and stops at the maximum', function (int $total, int $saving): void {
    expect((new Discount(CouponType::Percent, 20, 10000, 0))->on($total))->toBe($saving);
})->with([[32700, 6500], [64000, 10000], [50000, 10000], [49999, 9900], [500, 100], [499, 0], [0, 0]]);

it('never lets a customer lose a use for nothing', function (): void {
    // 3% of ₹33.33 is less than one rupee.
    $discount = new Discount(CouponType::Percent, 3, 10000, 0);

    expect($discount->neededPaise())->toBe(3334)->and($discount->on(3333))->toBe(0)->and($discount->on(3334))->toBe(100)
        ->and(problemOf(terms(['discount' => $discount]), total: 3333))->code->value->toBe('COUPON_MIN_ORDER')->missingPaise->toBe(1);
});

it('never takes more than the items cost', function (): void {
    expect((new Discount(CouponType::Flat, 5000, null, 0))->on(3000))->toBe(3000);
});

it('works out the status for staff', function (array $fields, string $now, CouponStatus $status): void {
    expect(terms($fields)->status(new DateTimeImmutable($now)))->toBe($status);
})->with([
    [[], '2026-12-15', CouponStatus::Live],
    [[], '2026-11-15', CouponStatus::StartsLater],
    [[], '2027-01-15', CouponStatus::Ended],
    [['totalLimit' => 5, 'used' => 5], '2026-12-15', CouponStatus::UsedUp],
    [['totalLimit' => 5, 'used' => 5], '2027-01-15', CouponStatus::Ended],
    [['switchedOff' => true], '2027-01-15', CouponStatus::SwitchedOff],
]);

it('cleans a typed code', function (): void {
    expect(CouponCode::clean(" save\u{00A0}50 "))->toBe('SAVE50')
        ->and(CouponCode::isValid('SAVE50'))->toBeTrue()->and(CouponCode::isValid('SAV'))->toBeFalse()
        ->and(CouponCode::isValid('SAVE-50'))->toBeFalse()->and(CouponCode::isValid(str_repeat('A', 16)))->toBeFalse();
});

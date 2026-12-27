<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Pricing\Domain\Models\Coupon;
use App\Support\Geo\GeoPoint;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-443, KAN-478: coupons in the cart. "Now" is Monday 28 Dec 2026, 12:00 in India.
 */

require_once __DIR__.'/../../Support/coupons.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 12:00', 'Asia/Kolkata'));
    $this->store = ourStore();
    $this->pin = $this->store->location;
    $this->check = fn (string $code, int $total = 40000) => $this->postJson(CART_COUPONS.'/check', ['code' => $code, 'item_total_paise' => $total]);
});

it('lists what works first, then what needs a bigger cart', function (): void {
    Coupon::factory()->create(['code' => 'FLAT50', 'per_customer_limit' => 1]);
    Coupon::factory()->percent(20, 10000)->in(liveBengaluru())->create(['code' => 'BLR20']);
    Coupon::factory()->at($this->store)->create(['code' => 'NEAR10', 'amount_paise' => 1000, 'min_order_paise' => 10000]);
    Coupon::factory()->create(['code' => 'BIG900', 'min_order_paise' => 90000]);
    Coupon::factory()->create(['code' => 'BIG500', 'min_order_paise' => 50000]);
    Coupon::factory()->in(delhi())->create(['code' => 'DELHI1']);
    Coupon::factory()->create(['code' => 'SECRET1', 'is_listed' => false]);
    Coupon::factory()->create(['code' => 'OFF1', 'switched_off_at' => now()]);
    Coupon::factory()->create(['code' => 'LATER1', 'starts_at' => now()->addMinute()]);
    Coupon::factory()->create(['code' => 'OLD1', 'starts_at' => now()->subDays(3), 'ends_at' => now()->subSecond()]);
    Coupon::factory()->create(['code' => 'FULL1', 'total_limit' => 1, 'used_count' => 1]);

    visitor($this->pin)->getJson(CART_COUPONS.'?item_total_paise=40000')->assertOk()
        ->assertJsonPath('data.*.coupon.code', ['BLR20', 'FLAT50', 'NEAR10', 'BIG500', 'BIG900'])
        ->assertJsonPath('data.*.saving_paise', [8000, 5000, 1000, 0, 0])->assertJsonPath('data.*.missing_paise', [0, 0, 0, 10000, 50000])->assertJsonPath('data.*.works', [true, true, true, false, false])
        ->assertJsonPath('data.0.coupon.city_names', ['Bengaluru'])->assertJsonPath('data.0.coupon.only_some_areas', false)->assertJsonPath('data.0.coupon.min_order_paise', 500)
        ->assertJsonPath('data.2.coupon.city_names', ['Bengaluru'])->assertJsonPath('data.2.coupon.only_some_areas', true)
        ->assertJsonPath('data.1.coupon', ['code' => 'FLAT50', 'type' => 'flat', 'amount_paise' => 5000, 'percent' => null, 'max_discount_paise' => null, 'min_order_paise' => 29900,
            'ends_at' => Coupon::query()->where('code', 'FLAT50')->sole()->ends_at->toIso8601String(), 'per_customer_limit' => 1, 'city_names' => null, 'only_some_areas' => false]);
    // No place yet: the coupons of the main store.
    expect(visitor(null)->getJson(CART_COUPONS.'?item_total_paise=40000')->assertOk()->json('data.0.coupon.code'))->toBe('BLR20');
    // Far from every store: only coupons for all cities.
    expect(visitor(new GeoPoint(19.07, 72.87))->getJson(CART_COUPONS.'?item_total_paise=40000')->assertOk()->json('data.*.coupon.code'))->toBe(['FLAT50', 'BIG500', 'BIG900']);
});

it('leaves out what the signed-in customer has used up', function (): void {
    $neha = Customer::factory()->create();
    Coupon::factory()->create(['code' => 'ONCE50', 'per_customer_limit' => 1]);
    placeWithCoupon(couponOrder('ONCE50', $neha));
    $list = CART_COUPONS.'?item_total_paise=40000';

    signedInShopper($neha)->getJson($list)->assertOk()->assertJsonCount(0, 'data');
    ($this->check)('ONCE50')->assertOk()->assertJsonPath('data.works', false)->assertJsonPath('data.problem.code', 'COUPON_ALREADY_USED')->assertJsonPath('data.problem.limit', 1)->assertJsonPath('data.coupon', null);
    signedInShopper(Customer::factory()->create())->getJson($list)->assertJsonCount(1, 'data');
    guest()->getJson($list)->assertJsonCount(1, 'data');
});

it('checks a typed code', function (): void {
    Coupon::factory()->percent(20, 10000)->create(['code' => 'FRESH20', 'is_listed' => false]);

    ($this->check)(' fresh 20 ', 32700)->assertOk()->assertJsonPath('data.code', 'FRESH20')->assertJsonPath('data.works', true)->assertJsonPath('data.saving_paise', 6500)
        ->assertJsonPath('data.problem', null)->assertJsonPath('data.coupon.percent', 20);
});

it('gives each reason with its values', function (array $fields, array $problem): void {
    Coupon::factory()->create(['code' => 'TEST50', ...$fields]);

    $answer = ($this->check)('TEST50', 20000)->assertOk()->assertJsonPath('data.works', false)->assertJsonPath('data.saving_paise', 0)
        ->assertJsonPath('data.problem', [...['code' => '', 'starts_at' => null, 'ends_at' => null, 'limit' => null, 'min_order_paise' => null, 'missing_paise' => null], ...$problem]);
    expect($answer->json('data.coupon') !== null)->toBe($problem['code'] === 'COUPON_MIN_ORDER');
})->with([
    'minimum' => [[], ['code' => 'COUPON_MIN_ORDER', 'min_order_paise' => 29900, 'missing_paise' => 9900]],
    'later' => [['starts_at' => '2026-12-29 18:30:00'], ['code' => 'COUPON_NOT_STARTED', 'starts_at' => '2026-12-29T18:30:00+00:00']],
    'ended' => [['starts_at' => '2026-12-01 00:00:00', 'ends_at' => '2026-12-27 18:29:59'], ['code' => 'COUPON_EXPIRED', 'ends_at' => '2026-12-27T18:29:59+00:00']],
    'used up' => [['total_limit' => 7, 'used_count' => 7], ['code' => 'COUPON_USED_UP', 'limit' => 7]],
    'switched off' => [['switched_off_at' => '2026-12-27 00:00:00', 'starts_at' => '2026-12-29 18:30:00'], ['code' => 'COUPON_INACTIVE']],
]);

it('says when a coupon is for another city', function (): void {
    Coupon::factory()->in(delhi())->create(['code' => 'DELHI50']);
    visitor($this->pin);
    ($this->check)('DELHI50')->assertOk()->assertJsonPath('data.problem.code', 'COUPON_NOT_HERE')->assertJsonPath('data.coupon', null);
});

it('stops guessing after 10 unknown codes', function (): void {
    Coupon::factory()->create(['code' => 'LISTED50']);
    Coupon::factory()->create(['code' => 'SECRET50', 'is_listed' => false]);
    foreach (range(1, 10) as $i) {
        ($this->check)("WRONG{$i}")->assertOk()->assertJsonPath('data.problem.code', 'COUPON_NOT_FOUND');
    }

    // Also a right guess gets no answer now.
    foreach (['WRONG11', 'SECRET50'] as $code) {
        ($this->check)($code)->assertTooManyRequests()->assertJsonPath('code', 'COUPON_TOO_MANY_TRIES')->assertHeader('Retry-After');
    }
    ($this->check)('LISTED50')->assertOk()->assertJsonPath('data.works', true);
    // Another customer goes on, and so does this one after 10 minutes.
    signedInShopper(Customer::factory()->create());
    ($this->check)('SECRET50')->assertOk();
    guest();
    $this->travel(11)->minutes();
    ($this->check)('SECRET50')->assertOk()->assertJsonPath('data.works', true);
});

it('checks the input', function (): void {
    expect(storeErrors($this->getJson(CART_COUPONS)))->toHaveKey('item_total_paise')
        ->and(storeErrors($this->getJson(CART_COUPONS.'?item_total_paise=-1')))->toHaveKey('item_total_paise')
        ->and(storeErrors($this->postJson(CART_COUPONS.'/check', ['item_total_paise' => 100])))->toHaveKey('code');
});

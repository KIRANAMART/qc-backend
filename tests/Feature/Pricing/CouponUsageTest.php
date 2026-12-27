<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Pricing\Domain\Models\Coupon;
use App\Modules\Pricing\Domain\Models\CouponRedemption;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-477: what coupons cost. "Now" is Monday 28 Dec 2026, 12:00 in India.
 */

require_once __DIR__.'/../../Support/coupons.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 12:00', 'Asia/Kolkata'));
    [$this->blr, $this->del] = [priceStore(), priceStore(delhi())];
    [$this->save, $this->fresh] = [Coupon::factory()->create(['code' => 'SAVE50']), Coupon::factory()->create(['code' => 'FRESH20'])];
    $this->use = fn (Coupon $coupon, $store, int $discount, string $day = '2026-12-20 10:00') => CouponRedemption::factory()
        ->state(['coupon_id' => $coupon->id, 'store_id' => $store->id, 'city_id' => $store->city_id, 'discount_paise' => $discount, 'placed_at' => CarbonImmutable::parse($day, 'Asia/Kolkata')->utc()]);
});

it('adds up the orders of each coupon', function (): void {
    ($this->use)($this->save, $this->blr, 5000)->create();
    ($this->use)($this->save, $this->del, 5000)->create(['item_total_paise' => 50050]);
    ($this->use)($this->save, $this->blr, 5000)->givenBack()->create();
    ($this->use)($this->fresh, $this->blr, 20000)->create();
    // One second before the first day.
    ($this->use)($this->fresh, $this->blr, 7000, '2026-11-28 23:59:59')->create();

    $staff = storeStaff('admin');
    $staff->getJson(COUPONS.'/report')->assertOk()
        ->assertJsonPath('data.total', ['orders' => 3, 'discount_paise' => 30000, 'item_total_paise' => 130050, 'average_item_total_paise' => 43400, 'given_back' => 1])
        ->assertJsonPath('data.coupons.*.coupon.code', ['FRESH20', 'SAVE50'])
        ->assertJsonPath('data.coupons.1.usage', ['orders' => 2, 'discount_paise' => 10000, 'item_total_paise' => 90050, 'average_item_total_paise' => 45000, 'given_back' => 1]);
    $staff->getJson(COUPONS.'/report?from=2026-11-28&to=2026-11-28')->assertOk()->assertJsonPath('data.total.discount_paise', 7000);
    $staff->getJson(COUPONS."/report?city_id={$this->del->city_id}")->assertOk()->assertJsonPath('data.total.orders', 1);
    $staff->getJson(COUPONS."/report?store_id={$this->blr->id}")->assertOk()->assertJsonPath('data.total.orders', 2);
    $staff->getJson(COUPONS.'/report?from=2026-12-28')->assertOk()->assertJsonPath('data.total.average_item_total_paise', null)->assertJsonPath('data.coupons', []);

    // A city head gets only the orders of the city, also of a coupon for all cities.
    $head = storeStaff(['pricing.coupons.view'], 'city', [$this->del->city_id]);
    $head->getJson(COUPONS.'/report')->assertOk()->assertJsonPath('data.total.orders', 1);
    $head->getJson(COUPONS."/{$this->save->id}")->assertOk()->assertJsonPath('data.discount_given_paise', 10000);
    $head->getJson(COUPONS."/{$this->save->id}/uses")->assertOk()->assertJsonCount(1, 'data');
    $head->getJson(COUPONS."/report?store_id={$this->blr->id}")->assertNotFound();
});

it('checks the days', function (string $query): void {
    expect(storeErrors(storeStaff('admin')->getJson(COUPONS.'/report'.$query)))->not->toBeEmpty();
})->with(['?from=2026-09-29&to=2026-12-28', '?from=2026-12-28&to=2026-12-27', '?from=2027-01-05', '?from=28-12-2026']);

it('lists the orders with a masked customer', function (): void {
    $neha = Customer::factory()->create(['name' => 'Neha Kumari Gupta', 'phone' => '+919812345641']);
    $use = ($this->use)($this->save, $this->blr, 5000)->create(['customer_id' => $neha->id, 'order_number' => 'KM-2612-000001']);
    ($this->use)($this->save, $this->blr, 4000, '2026-12-19 10:00')->givenBack()->create(['store_id' => null]);
    ($this->use)($this->fresh, $this->blr, 5000)->create();

    $url = COUPONS."/{$this->save->id}/uses";
    $staff = storeStaff('admin');
    $staff->getJson($url)->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0', [
        'order_id' => $use->order_id, 'order_number' => 'KM-2612-000001', 'placed_at' => '2026-12-20T04:30:00+00:00', 'status' => 'counted',
        'customer_id' => $neha->id, 'customer_name' => 'Neha G.', 'customer_phone' => '98••••••41', 'store_name' => $this->blr->name, 'store_code' => 'BLR-01', 'city_name' => 'Bengaluru',
        'item_total_paise' => 40000, 'discount_paise' => 5000,
    ])->assertJsonPath('data.1.customer_name', null)->assertJsonPath('data.1.store_name', null)
        ->assertJsonPath('meta.usage.orders', 1)->assertJsonPath('meta.usage.given_back', 1)->assertJsonPath('meta.total', 2);
    $staff->getJson("{$url}?status=given_back")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.usage.orders', 1);
    $staff->getJson("{$url}?per_page=1&page=2")->assertOk()->assertJsonPath('data.0.status', 'given_back');
    expect($staff->getJson($url)->content())->not->toContain('9812345641', 'Gupta');
});

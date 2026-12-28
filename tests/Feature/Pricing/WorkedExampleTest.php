<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Pricing\Domain\Models\Coupon;
use App\Modules\Pricing\Domain\Models\FeeConfig;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-452: the bill that is worked out by hand in docs/quotes.md, "Worked example". The numbers here are typed from there, never
 * calculated. The dev test customer-prices of qc-admin-web uses the same ones. Only the stock is a stand-in (KAN-84).
 */

require_once __DIR__.'/../../Support/quotes.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 12:00', 'Asia/Kolkata'));
    realPrices();
    $this->store = ourStore();
    $this->small = sold($this->store, 'Basmati 1 kg', 8950, 10000);
    $this->big = sold($this->store, 'Basmati 5 kg', 39900, 45000);
    $place = ['scope_type' => 'store', 'scope_id' => $this->store->id];
    FeeConfig::query()->create([...$place, 'kind' => 'delivery', 'free_from_paise' => 70000,
        'slabs' => [['from_paise' => 0, 'fee_paise' => 2500], ['from_paise' => 60000, 'fee_paise' => 1700]]]);
    FeeConfig::query()->create([...$place, 'kind' => 'charges', 'small_cart_on' => true, 'small_cart_below_paise' => 15000, 'small_cart_fee_paise' => 2000,
        'handling_on' => true, 'handling_fee_paise' => 700]);
    Coupon::factory()->percent(12, 10000)->create(['code' => 'HAND12']);
    $this->neha = Customer::factory()->create();
    $this->bill = function (array $more = []): array {
        visitor($this->store->location);

        return signedInShopper($this->neha)->postJson(QUOTES, ['items' => [item($this->small, 3), item($this->big)], 'coupon_code' => 'HAND12', ...$more])->assertOk()->json('data');
    };
});

it('matches the bill worked out by hand', function (): void {
    expect(($this->bill)()['bill'])->toBe(['item_total_paise' => 66750, 'mrp_total_paise' => 75000, 'coupon_discount_paise' => 8000, 'delivery_fee_paise' => 1700,
        'small_cart_fee_paise' => 0, 'handling_fee_paise' => 700, 'to_pay_paise' => 61150, 'saving_paise' => 16250, 'free_delivery_missing_paise' => 3250, 'small_cart_missing_paise' => 0]);

    $one = visitor($this->store->location)->postJson(QUOTES, ['items' => [item($this->small)]])->assertOk()->json('data.bill');
    expect($one)->toMatchArray(['item_total_paise' => 8950, 'delivery_fee_paise' => 2500, 'small_cart_fee_paise' => 2000, 'handling_fee_paise' => 700, 'to_pay_paise' => 14150]);
});

it('tells a price that changed after the item was added, and still charges a checkout that has started the old one', function (): void {
    $started = ($this->bill)(['keep_prices' => true]);
    changedTo($this->store, $this->small, 9450);

    $now = ($this->bill)(['items' => [item($this->small, 3, more: ['seen_price_paise' => 8950]), item($this->big, more: ['seen_price_paise' => 39900])], 'seen_fees' => $started['fees']]);
    expect($now['bill'])->toMatchArray(['item_total_paise' => 68250, 'coupon_discount_paise' => 8100, 'to_pay_paise' => 62550])
        ->and($now['changes'])->toBe(['needs_yes' => true, 'to_pay_before_paise' => 61150, 'items' => [
            ['kind' => 'item', 'pack_size_id' => $this->small->id, 'listing_id' => null, 'before_paise' => 8950, 'now_paise' => 9450],
        ]]);

    expect(signedInShopper($this->neha)->getJson(QUOTES."/{$started['kept']['id']}")->assertOk()->json('data.bill.to_pay_paise'))->toBe(61150);
});

<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Pricing\Domain\Models\Coupon;
use App\Modules\Pricing\Domain\Models\FeeConfig;
use App\Support\Geo\GeoPoint;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

/*
 * KAN-480: POST /customer/v1/pricing/quotes, the bill of a cart. "Now" is Monday 28 Dec 2026, 12:00 in India.
 */

require_once __DIR__.'/../../Support/quotes.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 12:00', 'Asia/Kolkata'));
    config(['stores.main_store' => '']);
    realPrices();
    $this->store = ourStore();
    $this->pin = $this->store->location;
    $this->quote = fn (array $items, array $more = []): TestResponse => visitor($this->pin)->postJson(QUOTES, ['items' => $items, ...$more]);
});

it('works out the whole bill', function (): void {
    $atta = sold($this->store, 'Atta', 21900, 24500);
    $milk = sold($this->store, 'Milk', 2800);
    $onion = sold($this->store, 'Onion', 3050, 9000, fields: ['sold_as' => 'loose']);
    Coupon::factory()->percent(20, 10000)->create(['code' => 'FRESH20']);

    ($this->quote)([item($atta), item($milk, 2), item($onion, 3)], ['coupon_code' => ' fresh 20'])->assertOk()
        ->assertJsonPath('data.lines.0', ['pack_size_id' => $atta->id, 'listing_id' => null, 'vendor_id' => null, 'quantity' => 1, 'status' => 'ok',
            'price_paise' => 21900, 'mrp_paise' => 24500, 'total_paise' => 21900, 'mrp_total_paise' => 24500, 'available' => null])
        ->assertJsonPath('data.lines.*.total_paise', [21900, 5600, 9150])
        // Loose items have no MRP.
        ->assertJsonPath('data.lines.2.mrp_paise', null)->assertJsonPath('data.lines.2.mrp_total_paise', 9150)
        ->assertJsonPath('data.bill', ['item_total_paise' => 36650, 'mrp_total_paise' => 39250, 'coupon_discount_paise' => 7300, 'delivery_fee_paise' => 0,
            'small_cart_fee_paise' => 0, 'handling_fee_paise' => 500, 'to_pay_paise' => 29850, 'saving_paise' => 9900, 'free_delivery_missing_paise' => 0, 'small_cart_missing_paise' => 0])
        ->assertJsonPath('data.coupon', ['code' => 'FRESH20', 'works' => true, 'discount_paise' => 7300, 'problem' => null])
        ->assertJsonPath('data.fees', firstFees()->toArray())
        ->assertJsonPath('data.changes', null)->assertJsonPath('data.can_order', true)->assertJsonPath('data.store_name', 'Indiranagar')->assertJsonPath('data.kept', null);
});

it('uses the fees of the store', function (): void {
    $milk = sold($this->store, 'Milk', 8000);
    ($this->quote)([item($milk)])->assertJsonPath('data.bill.to_pay_paise', 13000);
    FeeConfig::query()->create(['kind' => 'charges', 'scope_type' => 'store', 'scope_id' => $this->store->id, 'small_cart_on' => false, 'small_cart_below_paise' => 9900,
        'small_cart_fee_paise' => 2000, 'handling_on' => false, 'handling_fee_paise' => 500]);
    cache()->flush();

    ($this->quote)([item($milk)])->assertJsonPath('data.bill.to_pay_paise', 10500)->assertJsonPath('data.bill.small_cart_missing_paise', 0)
        ->assertJsonPath('data.fees.small_cart', null)->assertJsonPath('data.fees.handling_paise', 0);
});

it('takes the price of the chosen seller, with one delivery fee for the order', function (): void {
    $atta = sold($this->store, 'Atta', 5000, 6000);
    $shop = shopNear($this->pin);
    $listing = vendorSells($shop, $atta, 4500);

    ($this->quote)([item($atta), item($atta, 2, $listing)])->assertOk()
        ->assertJsonPath('data.lines.*.price_paise', [5000, 4500])->assertJsonPath('data.lines.*.vendor_id', [null, $shop->vendor_id])
        ->assertJsonPath('data.bill.item_total_paise', 14000)->assertJsonPath('data.bill.delivery_fee_paise', 1500)->assertJsonPath('data.can_order', true);
});

it('leaves out what nobody can get, and says what is wrong with the rest', function (): void {
    $milk = sold($this->store, 'Milk', 3000, stock: 2);
    $gone = sold($this->store, 'Bread', 4000, stock: 0);
    $hidden = sold($this->store, 'Curd', 5000);
    $hidden->product->update(['status' => 'hidden']);
    $elsewhere = sold(ourStore(['name' => 'Whitefield', 'location' => new GeoPoint(12.97, 77.75)]), 'Soy', 6000);

    ($this->quote)([item($milk, 3), item($gone), item($hidden), item($elsewhere)])->assertOk()
        ->assertJsonPath('data.lines.*.status', ['not_enough_stock', 'sold_out', 'not_sold_here', 'not_sold_here'])
        ->assertJsonPath('data.lines.*.available', [2, null, null, null])->assertJsonPath('data.lines.*.price_paise', [3000, 4000, null, null])
        ->assertJsonPath('data.lines.*.total_paise', [9000, 0, 0, 0])->assertJsonPath('data.bill.item_total_paise', 9000)->assertJsonPath('data.can_order', false);
    ($this->quote)([item($gone)])->assertJsonPath('data.bill.to_pay_paise', 0)->assertJsonPath('data.can_order', false);
});

it('can not be ordered while the store is closed, or without an address', function (): void {
    $milk = sold($this->store, 'Milk', 3000);
    visitor(null)->postJson(QUOTES, ['items' => [item($milk)], 'keep_prices' => true])->assertOk()
        ->assertJsonPath('data.lines.0.status', 'ok')->assertJsonPath('data.bill.to_pay_paise', 8000)->assertJsonPath('data.store_name', 'Indiranagar')
        ->assertJsonPath('data.can_order', false)->assertJsonPath('data.kept', null);
    // Nobody delivers there.
    visitor(new GeoPoint(19.07, 72.87))->postJson(QUOTES, ['items' => [item($milk)]])->assertOk()
        ->assertJsonPath('data.lines.0.status', 'not_sold_here')->assertJsonPath('data.can_order', false)->assertJsonPath('data.store_name', null);

    $this->travelTo(CarbonImmutable::parse('2026-12-28 03:00', 'Asia/Kolkata'));
    ($this->quote)([item($milk)])->assertJsonPath('data.lines.0.status', 'closed')->assertJsonPath('data.bill.item_total_paise', 3000)->assertJsonPath('data.can_order', false);
});

it('answers an empty cart', function (): void {
    ($this->quote)([])->assertOk()->assertJsonPath('data.lines', [])->assertJsonPath('data.bill.to_pay_paise', 0)->assertJsonPath('data.can_order', false);
});

it('keeps the bill when the coupon does not work', function (): void {
    $milk = sold($this->store, 'Milk', 10000);
    $neha = Customer::factory()->create();
    Coupon::factory()->create(['code' => 'ONCE50', 'per_customer_limit' => 1, 'min_order_paise' => 10000]);
    Coupon::factory()->create(['code' => 'BIG900', 'min_order_paise' => 90000]);
    placeWithCoupon(couponOrder('ONCE50', $neha));

    ($this->quote)([item($milk)], ['coupon_code' => 'BIG900'])->assertJsonPath('data.bill.to_pay_paise', 12000)->assertJsonPath('data.coupon.works', false)
        ->assertJsonPath('data.coupon.problem.code', 'COUPON_MIN_ORDER')->assertJsonPath('data.coupon.problem.missing_paise', 80000)->assertJsonPath('data.can_order', true);
    // The limit of a guest is checked after login.
    ($this->quote)([item($milk)], ['coupon_code' => 'ONCE50'])->assertJsonPath('data.bill.to_pay_paise', 7000);
    signedInShopper($neha)->postJson(QUOTES, ['items' => [item($milk)], 'coupon_code' => 'ONCE50'])->assertJsonPath('data.coupon.problem.code', 'COUPON_ALREADY_USED')
        ->assertJsonPath('data.coupon.discount_paise', 0)->assertJsonPath('data.bill.to_pay_paise', 12000);
});

it('is no way around the limit for wrong codes', function (): void {
    $milk = sold($this->store, 'Milk', 10000);
    Coupon::factory()->create(['code' => 'SECRET1', 'is_listed' => false, 'min_order_paise' => 10000]);
    Coupon::factory()->create(['code' => 'OPEN50', 'min_order_paise' => 10000]);
    foreach (range(1, 10) as $i) {
        ($this->quote)([item($milk)], ['coupon_code' => "WRONG{$i}"])->assertOk()->assertJsonPath('data.coupon.problem.code', 'COUPON_NOT_FOUND');
    }

    ($this->quote)([item($milk)], ['coupon_code' => 'SECRET1'])->assertStatus(429)->assertJsonPath('code', 'COUPON_TOO_MANY_TRIES');
    ($this->quote)([item($milk)], ['coupon_code' => 'OPEN50'])->assertOk()->assertJsonPath('data.coupon.works', true);
    ($this->quote)([item($milk)])->assertOk();
});

it('tells what changed since the customer saw the prices', function (): void {
    $paneer = sold($this->store, 'Paneer', 8500);
    $butter = sold($this->store, 'Butter', 11200);

    $changed = ($this->quote)([item($paneer, more: ['seen_price_paise' => 8900]), item($butter, more: ['seen_price_paise' => 11200])], ['seen_fees' => firstFees()->toArray()])->assertOk();
    expect($changed->json('data.changes'))->toBe(['needs_yes' => true, 'to_pay_before_paise' => 20600, 'items' => [
        ['kind' => 'delivery_fee', 'pack_size_id' => null, 'listing_id' => null, 'before_paise' => 0, 'now_paise' => 1500],
        ['kind' => 'item', 'pack_size_id' => $paneer->id, 'listing_id' => null, 'before_paise' => 8900, 'now_paise' => 8500],
    ]]);

    // The customer took the paneer out: the fee is higher, but that is no news.
    ($this->quote)([item($butter, more: ['seen_price_paise' => 11200])], ['seen_fees' => firstFees()->toArray()])->assertJsonPath('data.bill.delivery_fee_paise', 1500)
        ->assertJsonPath('data.changes', ['needs_yes' => false, 'to_pay_before_paise' => 13200, 'items' => []]);

    // Staff changed the fee.
    $seen = [...firstFees()->toArray(), 'delivery_steps' => [['from_paise' => 0, 'fee_paise' => 1000]]];
    ($this->quote)([item($butter)], ['seen_fees' => $seen])->assertJsonPath('data.changes.needs_yes', true)->assertJsonPath('data.changes.items.0.before_paise', 1000);
});

it('needs a yes when lower prices end a coupon', function (): void {
    $milk = sold($this->store, 'Milk', 29000);
    Coupon::factory()->create(['code' => 'SAVE50', 'amount_paise' => 5000, 'min_order_paise' => 29900]);

    ($this->quote)([item($milk, more: ['seen_price_paise' => 30000])], ['coupon_code' => 'SAVE50'])->assertJsonPath('data.bill.to_pay_paise', 29500)
        ->assertJsonPath('data.changes.to_pay_before_paise', 25500)->assertJsonPath('data.changes.needs_yes', true);
});

it('shows the old MRP while old packs may be on the shelf', function (): void {
    $milk = sold($this->store, 'Milk', 4500, 5000);
    $milk->update(['mrp_paise' => 6000]);
    storePrice($this->store, $milk)->update(['mrp_paise' => 6000, 'old_mrp_paise' => 5000]);

    ($this->quote)([item($milk)])->assertJsonPath('data.lines.0.mrp_paise', 5000)->assertJsonPath('data.bill.saving_paise', 500);
});

it('refuses wrong carts', function (array $body, string $field): void {
    $this->postJson(QUOTES, $body)->assertStatus(400)->assertJsonPath('code', 'VALIDATION_FAILED')->assertJsonPath('errors.0.field', $field);
})->with(function (): array {
    $id = '01kdhqvz0000000000000000aa';
    $item = ['pack_size_id' => $id, 'listing_id' => null, 'quantity' => 1];

    return [
        'no items' => [[], 'items'],
        'no quantity' => [['items' => [['pack_size_id' => $id]]], 'items.0.quantity'],
        'zero' => [['items' => [[...$item, 'quantity' => 0]]], 'items.0.quantity'],
        'part of a piece' => [['items' => [[...$item, 'quantity' => 1.5]]], 'items.0.quantity'],
        'too many' => [['items' => [[...$item, 'quantity' => 100]]], 'items.0.quantity'],
        'no id' => [['items' => [[...$item, 'pack_size_id' => 'milk']]], 'items.0.pack_size_id'],
        'the same twice' => [['items' => [$item, [...$item, 'pack_size_id' => strtoupper($id)]]], 'items.1.pack_size_id'],
        'an item that is text' => [['items' => ['milk']], 'items.0'],
        'half a fee table' => [['items' => [$item], 'seen_fees' => ['handling_paise' => 5]], 'seen_fees.delivery_steps'],
        'half a small cart fee' => [['items' => [$item], 'seen_fees' => ['delivery_steps' => [['from_paise' => 0, 'fee_paise' => 0]], 'handling_paise' => 0, 'small_cart' => ['fee_paise' => 1]]], 'seen_fees.small_cart.below_paise'],
    ];
});

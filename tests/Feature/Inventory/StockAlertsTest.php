<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Inventory\Contracts\Events\BackInStock;
use App\Modules\Inventory\Contracts\Stock\CommitStock;
use App\Modules\Inventory\Domain\Models\StockAlert;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Support\Geo\GeoPoint;
use App\Support\Outbox\OutboxMessage;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/*
 * KAN-538: "Notify me", and acceptance criterion 4: one event in the outbox when a product is back.
 */

require_once __DIR__.'/../../Support/reservations.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 12:00', 'Asia/Kolkata'));
    config(['stores.main_store' => '']);
    realStock();
    $this->store = ourStore();
    $this->size = sold($this->store, 'Atta', 2000);
    $this->item = stockWith($this->store, $this->size, 0);
    $this->asha = Customer::factory()->create();
});

function customerNear(Customer $customer, DarkStore $near): TestCase
{
    return signedInShopper($customer)->withHeaders(['X-Delivery-Location' => "{$near->location->latitude},{$near->location->longitude}"]);
}

function turnOnAlert(Customer $customer, ProductVariant $size, DarkStore $near, array $more = []): TestResponse
{
    return customerNear($customer, $near)->postJson(MY_ALERTS, ['pack_size_id' => $size->id, ...$more]);
}

/** What the scheduler does in the next minutes. */
function minutesPass(int $minutes): void
{
    test()->artisan('inventory:send-stock-alerts')->assertSuccessful();
    test()->travel($minutes)->minutes();
    test()->artisan('inventory:send-stock-alerts')->assertSuccessful();
}

/** @return list<array<string, mixed>> */
function restockEvents(): array
{
    return OutboxMessage::query()->where('type', BackInStock::TYPE)->orderBy('id')->get()->map(fn (OutboxMessage $event): array => $event->payload)->all();
}

it('turns a message on once, lists it and turns it off', function (): void {
    $id = turnOnAlert($this->asha, $this->size, $this->store, ['place_name' => 'Home'])->assertOk()
        ->assertJsonPath('data.status', 'waiting')->assertJsonPath('data.channel', 'sms')->assertJsonPath('data.place_name', 'Home')
        ->assertJsonPath('data.ends_at', now()->addDays(30)->toIso8601String())->assertJsonPath('data.product.name', 'Atta')->json('data.id');
    turnOnAlert($this->asha, $this->size, $this->store)->assertOk()->assertJsonPath('data.id', $id);

    // Somebody else neither sees it nor turns it off.
    $other = Customer::factory()->create();
    customerNear($other, $this->store)->getJson(MY_ALERTS)->assertOk()->assertJsonCount(0, 'data');
    customerNear($other, $this->store)->deleteJson(MY_ALERTS."/{$id}")->assertNoContent();

    customerNear($this->asha, $this->store)->getJson(MY_ALERTS)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);
    customerNear($this->asha, $this->store)->deleteJson(MY_ALERTS."/{$id}")->assertNoContent();
    customerNear($this->asha, $this->store)->deleteJson(MY_ALERTS."/{$id}")->assertNoContent();
    expect(StockAlert::query()->count())->toBe(0);
});

it('needs a login', function (): void {
    guest()->getJson(MY_ALERTS)->assertUnauthorized();
    guest()->postJson(MY_ALERTS, ['pack_size_id' => $this->size->id])->assertUnauthorized();
    guest()->deleteJson(MY_ALERTS.'/'.Str::ulid())->assertUnauthorized();
});

it('checks what it gets', function (array $body, string $field): void {
    customerNear($this->asha, $this->store)->postJson(MY_ALERTS, $body)->assertStatus(400)->assertJsonPath('errors.0.field', $field);
})->with([
    'nothing' => [[], 'pack_size_id'],
    'a link in the name' => [['pack_size_id' => '01jgabcdefghjkmnpqrstvwxyz', 'place_name' => 'http://x.example'], 'place_name'],
    'long name' => [['pack_size_id' => '01jgabcdefghjkmnpqrstvwxyz', 'place_name' => str_repeat('a', 41)], 'place_name'],
]);

it('says it is in stock when it is', function (): void {
    moveStock($this->item, 4);
    turnOnAlert($this->asha, $this->size, $this->store)->assertConflict()->assertJsonPath('code', 'IN_STOCK')
        ->assertJsonPath('sellers', [['listing_id' => null, 'open_now' => true, 'state' => 'few_left', 'left' => 4, 'most' => 4]]);
});

it('promises nothing it can not keep', function (): void {
    $reason = fn (TestResponse $answer): string => $answer->assertConflict()->assertJsonPath('code', 'ALERT_NOT_POSSIBLE')->json('reason');
    expect($reason(turnOnAlert($this->asha, packOf(name: 'Not here'), $this->store)))->toBe('not_sold_here')
        ->and($reason(signedInShopper($this->asha)->withHeaders(['X-Delivery-Location' => ''])->postJson(MY_ALERTS, ['pack_size_id' => $this->size->id])))->toBe('no_location')
        ->and($reason(signedInShopper($this->asha)->withHeaders(['X-Delivery-Location' => '28.600000,77.200000'])->postJson(MY_ALERTS, ['pack_size_id' => $this->size->id])))->toBe('no_store');
    $this->travelTo(CarbonImmutable::parse('2026-12-28 03:00', 'Asia/Kolkata'));
    expect($reason(turnOnAlert($this->asha, $this->size, $this->store)))->toBe('store_closed');
});

it('uses email without a confirmed mobile number', function (): void {
    $mail = Customer::factory()->create(['phone' => null, 'phone_verified_at' => null, 'email' => 'asha@example.com', 'email_verified_at' => now()]);
    turnOnAlert($mail, $this->size, $this->store)->assertOk()->assertJsonPath('data.channel', 'email');
    $nobody = Customer::factory()->create(['phone' => null, 'phone_verified_at' => null, 'email' => 'b@example.com', 'email_verified_at' => null]);
    turnOnAlert($nobody, $this->size, $this->store)->assertConflict()->assertJsonPath('code', 'ALERT_NEEDS_CONTACT');
});

it('stops at 30 open messages and at 20 changes a minute', function (): void {
    config(['inventory.alerts.max_open' => 1]);
    turnOnAlert($this->asha, $this->size, $this->store)->assertOk();
    $rice = sold($this->store, 'Rice', 3000);
    stockWith($this->store, $rice, 0);
    turnOnAlert($this->asha, $rice, $this->store)->assertConflict()->assertJsonPath('code', 'ALERT_LIMIT_REACHED')->assertJsonPath('limit', 1);
    // The one that is on already is fine.
    turnOnAlert($this->asha, $this->size, $this->store)->assertOk();
    foreach (range(4, 20) as $_) {
        customerNear($this->asha, $this->store)->deleteJson(MY_ALERTS.'/'.Str::ulid())->assertNoContent();
    }
    customerNear($this->asha, $this->store)->deleteJson(MY_ALERTS.'/'.Str::ulid())->assertTooManyRequests();
});

it('puts one event for everybody in the outbox when the product is back', function (): void {
    $ravi = Customer::factory()->create();
    $asha = turnOnAlert($this->asha, $this->size, $this->store, ['place_name' => 'Home'])->json('data.id');
    $second = turnOnAlert($ravi, $this->size, $this->store)->json('data.id');
    minutesPass(30);
    expect(restockEvents())->toBe([]);

    moveStock($this->item, 6);
    minutesPass(9);
    expect(restockEvents())->toBe([]);
    minutesPass(1);
    expect(restockEvents())->toHaveCount(1)->and(restockEvents()[0])->toEqual([
        'pack_size_id' => $this->size->id, 'product_id' => $this->size->product_id, 'store_id' => $this->store->id, 'city_id' => $this->store->city_id,
        'alerts' => [
            ['alert_id' => $asha, 'customer_id' => $this->asha->id, 'channel' => 'sms', 'place_name' => 'Home'],
            ['alert_id' => $second, 'customer_id' => $ravi->id, 'channel' => 'sms', 'place_name' => null],
        ],
    ]);
    customerNear($this->asha, $this->store)->getJson(MY_ALERTS)->assertJsonPath('data.0.status', 'sent');

    // Gone and back again: nobody asked a second time.
    moveStock($this->item, -6);
    moveStock($this->item, 6);
    minutesPass(11);
    expect(restockEvents())->toHaveCount(1);
});

it('sends nothing for a typing mistake', function (): void {
    turnOnAlert($this->asha, $this->size, $this->store)->assertOk();
    moveStock($this->item, 60);
    minutesPass(5);
    moveStock($this->item, -60);
    minutesPass(6);
    expect(restockEvents())->toBe([]);
    // Still waiting for the real one.
    moveStock($this->item, 2);
    minutesPass(10);
    expect(restockEvents())->toHaveCount(1);
});

it('waits for the morning', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 20:55', 'Asia/Kolkata'));
    turnOnAlert($this->asha, $this->size, $this->store)->assertOk();
    moveStock($this->item, 6);
    minutesPass(10);
    $this->travelTo(CarbonImmutable::parse('2026-12-29 08:59', 'Asia/Kolkata'));
    $this->artisan('inventory:send-stock-alerts');
    expect(restockEvents())->toBe([]);
    $this->travel(1)->minutes();
    $this->artisan('inventory:send-stock-alerts');
    expect(restockEvents())->toHaveCount(1);
});

it('counts a vendor only where it delivers, and only while it is open', function (): void {
    turnOnAlert($this->asha, $this->size, $this->store)->assertOk();
    // In the same city, but 25 km away.
    $far = shopNear(new GeoPoint($this->store->location->latitude + 0.22, $this->store->location->longitude));
    typeStock(vendorPortal($far->vendor), vendorSells($far, $this->size, 1900), 9);
    minutesPass(11);
    minutesPass(11);
    expect(restockEvents())->toBe([]);

    $near = shopNear($this->store->location);
    typeStock(vendorPortal($near->vendor), vendorSells($near, $this->size, 1900), 9);
    DB::table('partners.vendor_locations')->where('id', $near->id)->update(['switched_on' => false]);
    minutesPass(11);
    minutesPass(11);
    expect(restockEvents())->toBe([]);
    DB::table('partners.vendor_locations')->where('id', $near->id)->update(['switched_on' => true]);
    minutesPass(11);
    expect(restockEvents())->toHaveCount(1)->and(restockEvents()[0]['store_id'])->toBe($this->store->id);
});

it('forgets the message when the customer has bought it', function (): void {
    turnOnAlert($this->asha, $this->size, $this->store)->assertOk();
    $order = orderOf($this->asha->id, pieces($this->item, 1));
    moveStock($this->item, 6);
    reserve($order);
    expect(StockAlert::query()->count())->toBe(1);
    app(CommitStock::class)->commit($order->orderId);
    expect(StockAlert::query()->count())->toBe(0);
    minutesPass(11);
    expect(restockEvents())->toBe([]);
});

it('ends after 30 days, stays 7 days in the list and leaves only a number', function (): void {
    turnOnAlert($this->asha, $this->size, $this->store)->assertOk();
    $this->travel(30)->days();
    customerNear($this->asha, $this->store)->getJson(MY_ALERTS)->assertJsonPath('data.0.status', 'ended');
    moveStock($this->item, 6);
    minutesPass(11);
    expect(restockEvents())->toBe([]);
    $this->travel(7)->days();
    customerNear($this->asha, $this->store)->getJson(MY_ALERTS)->assertJsonCount(0, 'data');
    $this->artisan('inventory:clean-up-alerts')->assertSuccessful();
    expect(StockAlert::query()->count())->toBe(0)
        ->and((array) DB::table('inventory.stock_alert_totals')->sole())->toMatchArray(['store_id' => $this->store->id, 'pack_size_id' => $this->size->id, 'asked' => 1, 'sent' => 0]);

    // The next ones are added.
    moveStock($this->item, -6);
    turnOnAlert($this->asha, $this->size, $this->store)->assertOk();
    moveStock($this->item, 6);
    minutesPass(11);
    $this->travel(8)->days();
    $this->artisan('inventory:clean-up-alerts')->assertSuccessful();
    expect((array) DB::table('inventory.stock_alert_totals')->sole())->toMatchArray(['asked' => 2, 'sent' => 1]);
});

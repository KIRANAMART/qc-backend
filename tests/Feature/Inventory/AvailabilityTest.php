<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Inventory\Domain\Models\StockItem;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

/*
 * KAN-538: what customers see of the stock. Prices and stock are the real ones.
 */

require_once __DIR__.'/../../Support/reservations.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-28 12:00', 'Asia/Kolkata'));
    config(['stores.main_store' => '']);
    realStock();
    $this->store = ourStore();
    $this->atta = sold($this->store, 'Atta', 2000);
    $this->ask = fn (array $ids): array => visitor($this->store->location)->getJson(AVAILABILITY.'?'.http_build_query(['pack_size_ids' => $ids]))->assertOk()->json('data');
});

it('shows each seller with its own number, and the real one only when a few are left', function (): void {
    stockWith($this->store, $this->atta, 40);
    $shop = shopNear($this->store->location);
    $listing = vendorSells($shop, $this->atta, 1900);
    typeStock(vendorPortal($shop->vendor), $listing, 3);

    $answer = ($this->ask)([$this->atta->id, strtolower((string) Str::ulid())]);
    expect($answer)->toHaveCount(1)->and($answer[0])->toMatchArray(['pack_size_id' => $this->atta->id, 'sold_out' => false, 'can_notify' => false, 'stock_alert_id' => null])
        ->and(collect($answer[0]['sellers'])->keyBy('listing_id')->all())->toEqual([
            '' => ['listing_id' => null, 'open_now' => true, 'state' => 'in_stock', 'left' => null, 'most' => 10],
            $listing->id => ['listing_id' => $listing->id, 'open_now' => true, 'state' => 'few_left', 'left' => 3, 'most' => 3],
        ]);
    // The exact number of 40 is nowhere.
    expect(json_encode($answer))->not->toContain('40,')->not->toContain(':40');
});

it('offers a message when nobody has it', function (): void {
    $item = stockWith($this->store, $this->atta, 2);
    reserve(newOrder(pieces($item, 2)));
    expect(($this->ask)([$this->atta->id])[0])->toMatchArray(['sold_out' => true, 'can_notify' => true])
        ->and(($this->ask)([$this->atta->id])[0]['sellers'][0])->toMatchArray(['state' => 'sold_out', 'left' => null, 'most' => 0]);

    $customer = Customer::factory()->create();
    $here = ['X-Delivery-Location' => "{$this->store->location->latitude},{$this->store->location->longitude}"];
    $id = signedInShopper($customer)->withHeaders($here)->postJson(MY_ALERTS, ['pack_size_id' => $this->atta->id])->assertOk()->json('data.id');
    expect(signedInShopper($customer)->withHeaders($here)->getJson(AVAILABILITY.'?pack_size_ids[]='.$this->atta->id)->json('data.0.stock_alert_id'))->toBe($id);
    guest();
    expect(($this->ask)([$this->atta->id])[0]['stock_alert_id'])->toBeNull();
});

it('works without an address, and while the store is closed, but promises no message then', function (): void {
    stockWith($this->store, $this->atta, 0);
    config(['stores.main_store' => $this->store->code]);
    $this->flushHeaders()->getJson(AVAILABILITY.'?pack_size_ids[]='.$this->atta->id)->assertOk()->assertJsonPath('data.0.can_notify', false);

    $this->travelTo(CarbonImmutable::parse('2026-12-28 03:00', 'Asia/Kolkata'));
    $night = ($this->ask)([$this->atta->id])[0] ?? null;
    expect($night === null || $night['can_notify'] === false)->toBeTrue();
});

it('says a closed seller is closed, not sold out', function (): void {
    $shop = shopNear($this->store->location);
    $listing = vendorSells($shop, $this->atta, 1900);
    typeStock(vendorPortal($shop->vendor), $listing, 30);
    // Our store is open from 06:00, the vendor from 07:00.
    $this->travelTo(CarbonImmutable::parse('2026-12-28 06:30', 'Asia/Kolkata'));
    $size = ($this->ask)([$this->atta->id])[0];
    expect($size)->toMatchArray(['sold_out' => false, 'can_notify' => false])
        ->and(collect($size['sellers'])->firstWhere('listing_id', $listing->id))->toMatchArray(['open_now' => false, 'state' => 'in_stock', 'most' => 10]);
});

it('checks what it is asked', function (array $query, string $field): void {
    $this->getJson(AVAILABILITY.'?'.http_build_query($query))->assertStatus(400)->assertJsonPath('code', 'VALIDATION_FAILED')->assertJsonPath('errors.0.field', $field);
})->with([
    'nothing' => [[], 'pack_size_ids'],
    'no id' => [['pack_size_ids' => ['abc']], 'pack_size_ids.0'],
    'too many' => [['pack_size_ids' => array_fill(0, 101, '01jgabcdefghjkmnpqrstvwxyz')], 'pack_size_ids'],
]);

it('has one limit per order, for the bill and the stock', function (): void {
    expect(config('pricing.quotes.max_quantity'))->toBe(config('inventory.shop.max_per_order'))->toBe(10);
    stockWith($this->store, $this->atta, 40);
    visitor($this->store->location)->postJson(QUOTES, ['items' => [item($this->atta, 10)]])->assertOk();
    visitor($this->store->location)->postJson(QUOTES, ['items' => [item($this->atta, 11)]])->assertStatus(400);
    expect(StockItem::query()->sole()->available())->toBe(40);
});

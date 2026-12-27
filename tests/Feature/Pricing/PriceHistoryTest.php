<?php

declare(strict_types=1);

use App\Modules\Stores\Domain\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-441 / KAN-470: the price history of stores and vendors.
 */

require_once __DIR__.'/../../Support/pricing.php';

uses(RefreshDatabase::class);

const HISTORY = '/admin/v1/pricing/history';

it('shows who changed what, newest first, a page at a time', function (): void {
    $this->getJson(HISTORY)->assertUnauthorized();
    storeStaff(['orders.list.view'])->getJson(HISTORY)->assertForbidden();
    [$one, $two] = [priceStore(), priceStore()];
    [$milk, $curd] = [packOf(), packOf(name: 'Curd')];
    $staff = storeStaff('admin', name: 'Asha Rao');
    foreach ([[$one, $milk, 4500], [$one, $milk, 4400], [$two, $curd, 4000]] as [$store, $size, $price]) {
        $this->travel(1)->minutes();
        setPrice($staff, $store, $size, $price);
    }

    $page = $staff->getJson(HISTORY.'?per_page=2')->assertOk()->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.new_price_paise', 4000)->assertJsonPath('data.1.old_price_paise', 4500)->assertJsonPath('data.1.changed_by_name', 'Asha Rao')->assertJsonPath('data.1.store.code', $one->code);
    $staff->getJson(HISTORY.'?per_page=2&cursor='.$page->json('meta.next_cursor'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.new_price_paise', 4500);

    $prices = fn (string $query): array => $staff->getJson(HISTORY."?{$query}")->assertOk()->json('data.*.new_price_paise');
    expect($prices("store_id={$two->id}"))->toBe([4000])
        ->and($prices("pack_size_id={$milk->id}"))->toBe([4400, 4500])
        ->and($prices('search=curd'))->toBe([4000])
        ->and($prices('source=rule'))->toBe([])
        ->and($prices('of=vendors'))->toBe([]);
    $staff->getJson(HISTORY.'?from=2026-01-01&to=2026-06-30')->assertStatus(400);
});

it('knows the lowest price of the last 30 days, also one that began earlier', function (): void {
    $store = priceStore();
    $size = packOf();
    $staff = storeStaff('admin');
    $lowest = fn (): ?int => storeStaff('admin')->getJson(HISTORY."?store_id={$store->id}&pack_size_id={$size->id}")->assertOk()->json('meta.lowest_30_days_paise');
    setPrice($staff, $store, $size, 3000);
    $this->travel(20)->days();
    setPrice(storeStaff('admin'), $store, $size, 4000);
    $this->travel(20)->days();
    // 3000 was the price until 20 days ago.
    expect($lowest())->toBe(3000);
    $this->travel(11)->days();
    expect($lowest())->toBe(4000);
});

it('shows a city head only the own stores', function (): void {
    $mine = priceStore();
    $theirs = priceStore(City::factory()->live()->create(['code' => 'DEL']));
    $size = packOf();
    $staff = storeStaff('admin');
    setPrice($staff, $mine, $size, 4500);
    setPrice($staff, $theirs, $size, 4600);

    $head = storeStaff('city_head', 'city', [$mine->city_id]);
    expect($head->getJson(HISTORY)->assertOk()->json('data.*.new_price_paise'))->toBe([4500]);
    $head->getJson(HISTORY."?store_id={$theirs->id}")->assertNotFound();
});

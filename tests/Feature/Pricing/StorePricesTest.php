<?php

declare(strict_types=1);

use App\Modules\Catalog\Contracts\StoreGoods\FindsStorePrices;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Pricing\Domain\Models\PriceChange;
use App\Modules\Pricing\Domain\Models\StorePrice;
use App\Modules\Stores\Domain\Models\City;
use App\Support\Outbox\OutboxMessage;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/*
 * KAN-441 / KAN-470: the store price list under /admin/v1/pricing/prices.
 */

require_once __DIR__.'/../../Support/pricing.php';

uses(RefreshDatabase::class);

it('needs a signed-in staff member with the permission', function (): void {
    [$store, $size] = [priceStore(), packOf()];
    $reads = [['GET', PRICES."?store_id={$store->id}"], ['GET', PRICES."/{$size->id}"], ['GET', PRICES.'/download'], ['GET', PRICES.'/download-size']];
    $changes = [['PUT', PRICES."/{$size->id}"], ['POST', PRICES.'/back-to-rule'], ['POST', PRICES.'/copy'], ['POST', PRICES."/{$size->id}/new-packs-only"]];
    foreach ([...$reads, ...$changes] as [$method, $url]) {
        $this->json($method, $url)->assertUnauthorized();
    }
    $viewer = storeStaff(['pricing.price-list.view']);
    foreach ($changes as [$method, $url]) {
        $viewer->json($method, $url)->assertForbidden();
    }
    foreach ($reads as [$method, $url]) {
        $viewer->json($method, $url)->assertOk();
    }
    $other = storeStaff(['orders.list.view']);
    foreach ($reads as [$method, $url]) {
        $other->json($method, $url)->assertForbidden();
    }
});

it('lists every active pack size of a store, with counts for the tabs', function (): void {
    $store = priceStore();
    [$atta, $bread, $curd] = [packOf(24500, name: 'Atta'), packOf(name: 'Bread'), packOf(name: 'Curd')];
    milk('Hidden milk')->update(['status' => 'hidden']);
    $staff = storeStaff('admin');
    setPrice($staff, $store, $atta, 23000, ['cost_paise' => 23500]);
    setPrice($staff, priceStore(), $bread, 4000);

    $list = $staff->getJson(PRICES."?store_id={$store->id}")->assertOk()
        ->assertJsonPath('meta.status_counts', ['all' => 3, 'no_price' => 2, 'hand' => 1, 'below_cost' => 1])
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('data.0.price_paise', 23000)->assertJsonPath('data.0.percent_off', 6)->assertJsonPath('data.0.set_by', 'hand')
        ->assertJsonPath('data.0.below_cost', true)->assertJsonPath('data.0.pack_size.mrp_paise', 24500)
        ->assertJsonPath('data.1.price_paise', null)->assertJsonPath('data.1.version', 0);
    expect($list->json('data.*.pack_size.product.name'))->toBe(['Atta', 'Bread', 'Curd']);

    $names = fn (string $query): array => $staff->getJson(PRICES."?store_id={$store->id}&{$query}")->assertOk()->json('data.*.pack_size.product.name');
    expect($names('status=no_price'))->toBe(['Bread', 'Curd'])
        ->and($names('status=below_cost'))->toBe(['Atta'])
        ->and($names('search=bre'))->toBe(['Bread'])
        ->and($names('search='.strtolower($curd->sku)))->toBe(['Curd'])
        ->and($names("brand_id={$bread->product->brand_id}"))->toBe(['Bread'])
        ->and($names("category_id={$bread->product->category_id}"))->toHaveCount(3)
        ->and($names('sort=changed')[0])->toBe('Atta')
        ->and($names('per_page=2&page=2'))->toBe(['Curd']);
    $staff->getJson(PRICES)->assertStatus(400);
});

it('sets a price by hand with history, event and the shop price, all in one transaction', function (): void {
    [$store, $size] = [priceStore(), packOf()];
    $staff = storeStaff('admin', name: 'Asha Rao');

    $staff->putJson(PRICES."/{$size->id}", typed($store, $size, ['price_paise' => 4500, 'cost_paise' => 4000, 'note' => 'Offer nearby']))->assertOk()
        ->assertJsonPath('data.stores.0.price_paise', 4500)->assertJsonPath('data.stores.0.cost_paise', 4000)->assertJsonPath('data.stores.0.changed_by_name', 'Asha Rao')
        ->assertJsonPath('data.stores.0.version', 1);

    $line = PriceChange::query()->sole();
    expect($line->only(['store_id', 'listing_id', 'old_price_paise', 'new_price_paise', 'mrp_paise', 'actor_name', 'note']))
        ->toBe(['store_id' => $store->id, 'listing_id' => null, 'old_price_paise' => null, 'new_price_paise' => 4500, 'mrp_paise' => 5000, 'actor_name' => 'Asha Rao', 'note' => 'Offer nearby'])
        ->and(priceEvents())->toEqual([['store_id' => $store->id, 'listing_id' => null, 'vendor_id' => null, 'product_id' => $size->product_id, 'pack_size_id' => $size->id,
            'old_price_paise' => null, 'new_price_paise' => 4500, 'mrp_paise' => 5000, 'source' => 'hand']])
        ->and(app(FindsStorePrices::class)->of($store->id, [$size->id]))->toBe([$size->id => 4500])
        ->and(AuditEntry::query()->where('action', 'price.cost_changed')->count())->toBe(1);

    // The same again changes nothing.
    setPrice($staff, $store, $size, 4500);
    expect(PriceChange::query()->count())->toBe(1)->and(storePrice($store, $size)->version)->toBe(1);
});

it('saves neither price nor history when the event can not be saved', function (): void {
    [$store, $size] = [priceStore(), packOf()];
    $staff = storeStaff('admin');
    // The outbox refuses the event: the whole change must be gone.
    DB::unprepared("create function pg_temp.no_event() returns trigger language plpgsql as \$\$ begin if new.type = 'pricing.price_changed.v1' then raise exception 'outbox down'; end if; return new; end \$\$;
        create trigger no_event before insert on ".(new OutboxMessage)->getTable().' for each row execute function pg_temp.no_event()');

    $staff->putJson(PRICES."/{$size->id}", typed($store, $size, ['price_paise' => 4500]))->assertStatus(500);

    expect(StorePrice::query()->count())->toBe(0)->and(PriceChange::query()->count())->toBe(0);
});

it('refuses a price above MRP or outside the brand rule, with a problem that says why', function (): void {
    $store = priceStore();
    $staff = storeStaff('admin');
    $size = packOf(3800, ['brand_id' => brandWith('max_discount', 20)->id]);
    $only = packOf(2800, ['brand_id' => brandWith('mrp_only', name: 'Amul')->id], 'Butter');
    $put = fn ($size, int $price) => $staff->putJson(PRICES."/{$size->id}", typed($store, $size, ['price_paise' => $price]));

    $put($size, 3801)->assertStatus(409)->assertHeader('Content-Type', 'application/problem+json')->assertJsonPath('code', 'PRICE_ABOVE_MRP')
        ->assertJsonPath('detail', 'More than the MRP of ₹38.00. Nobody may sell above MRP.')->assertJsonPath('highest_price_paise', 3800);
    $put($size, 3039)->assertStatus(409)->assertJsonPath('code', 'PRICE_BELOW_LIMIT')->assertJsonPath('lowest_price_paise', 3040)
        ->assertJsonPath('detail', 'Sunrise allows at most 20% off. The lowest price is ₹30.40.');
    $put($only, 2700)->assertStatus(409)->assertJsonPath('code', 'PRICE_MRP_ONLY');
    $put($size, 3040)->assertOk();
    expect(storeErrors($put($size, 0)))->toHaveKey('price_paise')
        ->and(StorePrice::query()->where('store_id', $store->id)->count())->toBe(1);
});

it('keeps the database itself from holding a price above MRP, or changing the history', function (): void {
    $price = StorePrice::factory()->create();
    expect(fn () => DB::transaction(fn () => $price->update(['price_paise' => 5001])))->toThrow(QueryException::class);

    [$store, $size] = [priceStore(), packOf()];
    setPrice(storeStaff('admin'), $store, $size, 4500);
    expect(fn () => DB::transaction(fn () => PriceChange::query()->update(['new_price_paise' => 1])))->toThrow(QueryException::class, 'append-only')
        ->and(fn () => DB::transaction(fn () => PriceChange::query()->delete()))->toThrow(QueryException::class, 'append-only');
});

it('asks before a price moves by more than half', function (): void {
    [$store, $size] = [priceStore(), packOf()];
    $staff = storeStaff('admin');
    setPrice($staff, $store, $size, 3200);

    $staff->putJson(PRICES."/{$size->id}", typed($store, $size, ['price_paise' => 320]))->assertStatus(409)->assertJsonPath('code', 'PRICE_NEEDS_CONFIRMATION');
    expect(storePrice($store, $size)->price_paise)->toBe(3200);
    $staff->putJson(PRICES."/{$size->id}", typed($store, $size, ['price_paise' => 320, 'confirm_unusual' => true]))->assertOk();
});

it('does not overwrite a price somebody else changed meanwhile', function (): void {
    [$store, $size] = [priceStore(), packOf()];
    $body = typed($store, $size, ['price_paise' => 4400]);
    setPrice(storeStaff('admin', name: 'Ravi Kumar'), $store, $size, 4500);

    storeStaff('admin')->putJson(PRICES."/{$size->id}", $body)->assertStatus(409)->assertJsonPath('code', 'PRICE_VERSION_CONFLICT')->assertJsonPath('price_paise', 4500)
        ->assertJsonPath('detail', 'Ravi Kumar changed this price a moment ago. Nothing was saved. Load the new price and try again.');
});

it('sets several stores at once, all or nothing, and copies prices', function (): void {
    [$one, $two, $three] = [priceStore(), priceStore(), priceStore()];
    [$size, $other] = [packOf(), packOf(name: 'Curd')];
    $staff = storeStaff('admin');
    setPrice($staff, $two, $size, 1000);

    $staff->putJson(PRICES."/{$size->id}", typed($one, $size, ['price_paise' => 4500, 'also_store_ids' => [$two->id]]))->assertStatus(409)->assertJsonPath('code', 'PRICE_NEEDS_CONFIRMATION');
    expect(storePrice($one, $size))->toBeNull();
    setPrice($staff, $one, $size, 4500, ['also_store_ids' => [$two->id]]);
    expect(storePrice($two, $size)->price_paise)->toBe(4500);

    $staff->postJson(PRICES.'/copy', ['store_id' => $one->id, 'pack_size_ids' => [$size->id, $other->id], 'to_store_ids' => [$three->id]])->assertOk()
        ->assertJsonPath('data.done', [['pack_size_id' => $size->id, 'store_id' => $three->id]])
        ->assertJsonPath('data.failed.0.code', 'PRICE_NOT_SET')->assertJsonPath('data.failed.0.pack_size_id', $other->id);
    expect(PriceChange::query()->where('store_id', $three->id)->sole()->note)->toBe("Copied from {$one->name}, {$one->code}");
});

it('shows and changes only the stores of a city head', function (): void {
    $mine = priceStore();
    $theirs = priceStore(City::factory()->live()->create(['code' => 'DEL']));
    $size = packOf();
    $head = storeStaff('city_head', 'city', [$mine->city_id]);

    $head->getJson(PRICES."?store_id={$theirs->id}")->assertNotFound();
    $head->putJson(PRICES."/{$size->id}", typed($theirs, $size, ['price_paise' => 4500]))->assertNotFound();
    $head->putJson(PRICES."/{$size->id}", typed($mine, $size, ['price_paise' => 4500, 'also_store_ids' => [$theirs->id]]))->assertNotFound();
    $head->postJson(PRICES.'/copy', ['store_id' => $theirs->id, 'pack_size_ids' => [$size->id], 'to_store_ids' => [$mine->id]])->assertNotFound();
    expect(StorePrice::query()->count())->toBe(0);
    setPrice($head, $mine, $size, 4500);
    expect($head->getJson(PRICES."/{$size->id}")->assertOk()->json('data.stores.*.store.id'))->toBe([$mine->id])
        ->and($head->getJson(PRICES.'/download')->assertOk()->getContent())->not->toContain($theirs->code)
        ->and($head->getJson(PRICES."/download?store_id={$theirs->id}")->status())->toBe(404);
});

it('keeps prices below the old MRP after the MRP went up, until only new packs are left', function (): void {
    $store = priceStore();
    $staff = storeStaff('admin');
    [$byRule, $byHand] = [packOf(10000), packOf(10000, name: 'Curd')];
    $only = packOf(10000, ['brand_id' => brandWith('mrp_only')->id], 'Butter');
    $staff->postJson(RULES, ruleBody())->assertCreated();
    setPrice($staff, $store, $byHand, 9500);

    foreach ([$byRule, $byHand, $only] as $size) {
        changeMrp($staff, $size, 11000);
    }
    expect([storePrice($store, $byRule)->price_paise, storePrice($store, $byHand)->price_paise, storePrice($store, $only)->price_paise])->toBe([9000, 9500, 10000]);
    $staff->getJson(PRICES."/{$byRule->id}")->assertJsonPath('data.stores.0.old_mrp_paise', 10000);

    foreach ([$byRule, $byHand, $only] as $size) {
        $staff->postJson(PRICES."/{$size->id}/new-packs-only", ['store_ids' => [$store->id]])->assertOk()->assertJsonPath('data.stores.0.old_mrp_paise', null);
    }
    expect([storePrice($store, $byRule)->price_paise, storePrice($store, $byHand)->price_paise, storePrice($store, $only)->price_paise])->toBe([9900, 9500, 11000]);
});

it('lowers every price above a lower MRP in the same save', function (): void {
    $store = priceStore();
    $staff = storeStaff('admin');
    $size = packOf(5000);
    setPrice($staff, $store, $size, 4800);

    changeMrp($staff, $size, 4500);

    $row = storePrice($store, $size);
    expect([$row->price_paise, $row->mrp_paise, $row->origin->value])->toBe([4500, 4500, 'hand'])
        ->and(priceHistory($size->id))->toBe([[null, 4800, 'hand'], [4800, 4500, 'mrp']]);
    // Lower again, but not below the price: nothing to do.
    setPrice($staff, $store, $size, 4000);
    changeMrp($staff, $size, 4200);
    expect(storePrice($store, $size)->price_paise)->toBe(4000);
});

it('downloads prices that can be sent back', function (): void {
    $store = priceStore();
    [$size] = [packOf(), packOf(name: 'Curd')];
    $staff = storeStaff('admin');
    setPrice($staff, $store, $size, 4550, ['cost_paise' => 4000]);

    $csv = $staff->get(PRICES.'/download')->assertOk()->assertHeader('Content-Type', 'text/csv; charset=utf-8')->getContent();
    expect($csv)->toContain('store_code,sku,selling_price,buying_cost,note')->toContain("{$store->code},{$size->sku},45.50,40.00,")->toContain(',50.00,hand');
    $staff->getJson(PRICES.'/download-size?only=no_price')->assertExactJson(['data' => ['rows' => 1, 'pack_sizes' => 2, 'stores' => 1, 'max_rows' => 5000]]);
    config(['pricing.files.max_rows' => 1]);
    $staff->getJson(PRICES.'/download')->assertStatus(409)->assertJsonPath('code', 'PRICE_FILE_TOO_LARGE');
});

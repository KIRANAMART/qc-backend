<?php

declare(strict_types=1);

use App\Modules\Inventory\Application\Shared\StockException;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/*
 * KAN-502 / KAN-534: the vendor's own stock under /vendor/v1/inventory.
 */

require_once __DIR__.'/../../Support/vendor-stock.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->place = pricingVendor();
    $this->shop = $this->place->vendor;
});

it('needs an owner or manager', function (): void {
    $one = MY_STOCK.'/'.goods($this->place)->id;
    $calls = [['GET', MY_STOCK], ['POST', MY_STOCK], ['PUT', MY_STOCK.'/levels'], ['GET', MY_LOW_STOCK], ['GET', "{$one}/reserved"], ['GET', "{$one}/history"], ['POST', "{$one}/mark-sold-out"], ['POST', "{$one}/sell-again"], ['POST', "{$one}/add"],
        ['POST', '/vendor/v1/inventory/additions/'.Str::ulid().'/undo']];
    foreach ($calls as [$method, $url]) {
        $this->json($method, $url)->assertUnauthorized();
    }
    $packer = vendorPortal($this->shop, 'packer');
    foreach ($calls as [$method, $url]) {
        $packer->json($method, $url)->assertForbidden();
    }
    storeStaff('admin')->getJson(MY_STOCK)->assertUnauthorized();
    vendorPortal($this->shop, 'manager')->getJson(MY_STOCK)->assertOk();
});

it('puts a product with a price on sale with its first number, 0 too', function (): void {
    [$milk, $curd] = [goods($this->place), goods($this->place, 'Curd')];
    $me = vendorPortal($this->shop);
    $me->postJson(VENDOR_PRICES, ['prices' => [['listing_id' => $milk->id, 'price_paise' => 4500], ['listing_id' => $curd->id, 'price_paise' => 4500]]])->assertOk()->assertJsonCount(2, 'data.done');
    expect(stockRow($me, $milk))->toMatchArray(['status' => 'not_counted', 'on_hand' => null, 'to_sell' => 0, 'has_price' => true]);

    typeStock($me, $milk, 12)->assertJsonPath('data.done', [$milk->id]);
    typeStock($me, $curd, 0)->assertJsonPath('data.done', [$curd->id]);

    expect(stockRow($me, $milk))->toMatchArray(['status' => 'in_stock', 'on_hand' => 12, 'reserved' => 0, 'to_sell' => 12])
        ->and(stockRow($me, $curd))->toMatchArray(['status' => 'out', 'on_hand' => 0])
        ->and(ledgerOf(shelfItem($milk)))->toBe([['adjust', 12, 12, 'Kavya Shetty']])
        ->and(ledgerOf(shelfItem($curd)))->toBe([]);
    // The product pages of the vendor read the same numbers.
    $me->getJson(LISTINGS)->assertOk()->assertJsonPath('data.0.stock', 0)->assertJsonPath('data.0.status', 'live')->assertJsonPath('data.1.stock', 12)->assertJsonPath('data.1.status', 'live');
    expect(stockEvents())->toHaveCount(1)->and(stockEvents()[0])->toMatchArray(['store_id' => null, 'location_id' => $this->place->id, 'vendor_id' => $this->shop->id, 'listing_id' => $milk->id, 'quantity' => 12, 'available' => 12, 'was_available' => 0]);
    expectLedgerToMatch();
});

it('saves many numbers, each on its own', function (): void {
    [$moved, $held, $much, $fine, $stopped] = [goods($this->place, 'A'), goods($this->place, 'B'), goods($this->place, 'C'), goods($this->place, 'D'), goods($this->place, 'E')];
    $me = vendorPortal($this->shop);
    foreach ([$moved, $held, $much, $fine, $stopped] as $one) {
        typeStock($me, $one, 10);
    }
    promise($held, 3);
    packed(shelfItem($moved), 1);
    $stopped->variant->product->update(['status' => 'hidden']);
    $other = goods(pricingVendor(), 'F');

    $failed = $me->postJson(MY_STOCK, ['counts' => [
        ['listing_id' => $moved->id, 'on_hand' => 20, 'seen_on_hand' => 10],
        ['listing_id' => $held->id, 'on_hand' => 2, 'seen_on_hand' => 10],
        ['listing_id' => $much->id, 'on_hand' => 511, 'seen_on_hand' => 10],
        ['listing_id' => $fine->id, 'on_hand' => 4, 'seen_on_hand' => 10],
        ['listing_id' => $stopped->id, 'on_hand' => 4, 'seen_on_hand' => 10],
        ['listing_id' => $other->id, 'on_hand' => 4, 'seen_on_hand' => null],
    ]])->assertOk()->assertJsonPath('data.done', [$fine->id])->json('data.failed');
    expect(array_column($failed, 'code'))->toBe(['STOCK_CHANGED', 'STOCK_BELOW_RESERVED', 'STOCK_NEEDS_CONFIRMATION', 'LISTING_STOPPED', 'LISTING_NOT_FOUND'])
        ->and($failed[0]['on_hand'])->toBe(9)
        ->and($failed[1]['message'])->toBe('3 are in open orders. Type 3 or more.')
        ->and(StockItem::query()->where('listing_id', $other->id)->exists())->toBeFalse();

    typeStock($me, $much, 511, 10, ['confirm_unusual' => true])->assertJsonPath('data.done', [$much->id]);
    // A reservation moves nothing on the shelf, and the same number twice is fine.
    typeStock($me, $held, 3, 10)->assertJsonPath('data.done', [$held->id]);
    typeStock($me, $held, 3, 10)->assertJsonPath('data.done', [$held->id]);
    expect(ledgerOf(shelfItem($held)))->toHaveCount(2)->and(stockRow($me, $held))->toMatchArray(['on_hand' => 3, 'reserved' => 3, 'to_sell' => 0, 'status' => 'out']);
    expectLedgerToMatch();
});

it('refuses numbers that make no sense', function (): void {
    $milk = goods($this->place);
    $me = vendorPortal($this->shop);
    foreach ([-1, 100_000, 1.5, 'many', null] as $wrong) {
        $me->postJson(MY_STOCK, ['counts' => [['listing_id' => $milk->id, 'on_hand' => $wrong, 'seen_on_hand' => null]]])->assertBadRequest();
    }
    $me->postJson(MY_STOCK, ['counts' => [['listing_id' => $milk->id, 'on_hand' => 1]]])->assertBadRequest();
    $me->putJson(MY_STOCK.'/levels', ['levels' => [['listing_id' => $milk->id, 'low_at' => 10_000]]])->assertBadRequest();
    $me->postJson(MY_STOCK."/{$milk->id}/add", ['pieces' => 0, 'idempotency_key' => 'x'])->assertBadRequest();
});

it('never shows or changes the stock of another vendor', function (): void {
    $theirs = goods($otherPlace = pricingVendor());
    $them = vendorPortal($otherPlace->vendor);
    typeStock($them, $theirs, 10);
    $goods = $them->postJson(MY_STOCK."/{$theirs->id}/add", ['pieces' => 5, 'idempotency_key' => 'k1'])->assertCreated()->json('data.id');
    $one = MY_STOCK."/{$theirs->id}";

    $me = vendorPortal($this->shop);
    foreach (['', "?listing_id={$theirs->id}", "?location_id={$otherPlace->id}"] as $query) {
        $me->getJson(MY_STOCK.$query)->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.status_counts.all', 0);
    }
    $me->getJson(MY_LOW_STOCK."?location_id={$otherPlace->id}")->assertOk()->assertJsonCount(0, 'data');
    $me->getJson("{$one}/history")->assertNotFound();
    $me->getJson("{$one}/reserved")->assertNotFound();
    $me->postJson("{$one}/mark-sold-out")->assertNotFound();
    $me->postJson("{$one}/sell-again")->assertNotFound();
    $me->postJson("{$one}/add", ['pieces' => 5, 'idempotency_key' => 'k2'])->assertNotFound();
    $me->postJson("/vendor/v1/inventory/additions/{$goods}/undo")->assertNotFound();
    $me->putJson(MY_STOCK.'/levels', ['levels' => [['listing_id' => $theirs->id, 'low_at' => 3]]])->assertNotFound();
    typeStock($me, $theirs, 99, 15)->assertJsonPath('data.done', [])->assertJsonPath('data.failed.0.code', 'LISTING_NOT_FOUND')->assertJsonPath('data.failed.0.on_hand', null);

    expect(stockOf(shelfItem($theirs)))->toBe([15, 0])->and(shelfItem($theirs)->sold_out_at)->toBeNull()->and(DB::table('inventory.listing_levels')->count())->toBe(0);
});

it('marks a product as sold out until somebody sells it again', function (): void {
    $milk = goods($this->place);
    $me = vendorPortal($this->shop);
    $me->postJson(MY_STOCK."/{$milk->id}/mark-sold-out")->assertConflict()->assertJsonPath('code', 'STOCK_NOT_COUNTED');
    typeStock($me, $milk, 10);
    promise($milk, 2);
    $before = count(stockEvents());

    $me->postJson(MY_STOCK."/{$milk->id}/mark-sold-out")->assertNoContent();
    $me->postJson(MY_STOCK."/{$milk->id}/mark-sold-out")->assertNoContent();
    $row = stockRow($me, $milk);
    expect($row)->toMatchArray(['status' => 'sold_out', 'on_hand' => 10, 'reserved' => 2, 'to_sell' => 0])->and($row['sold_out']['by_name'])->toBe('Kavya Shetty')
        ->and(array_slice(stockEvents(), $before))->toHaveCount(1)
        ->and(stockEvents()[$before])->toMatchArray(['movement_id' => null, 'available' => 0, 'was_available' => 8]);
    // No new order gets it, but one that is placed can be packed.
    expect(fn () => promise($milk, 1))->toThrow(StockException::class);
    packed(shelfItem($milk), 2, 2);
    // A number alone never sells it again.
    typeStock($me, $milk, 30, 8);
    expect(stockRow($me, $milk))->toMatchArray(['status' => 'sold_out', 'on_hand' => 30, 'to_sell' => 0]);

    $me->postJson(MY_STOCK."/{$milk->id}/sell-again")->assertNoContent();
    expect(stockRow($me, $milk))->toMatchArray(['status' => 'in_stock', 'to_sell' => 30, 'sold_out' => null])
        ->and(DB::table('identity.audit_entries')->where('subject_id', shelfItem($milk)->id)->orderBy('id')->pluck('action')->all())->toBe(['vendor_stock.marked_sold_out', 'vendor_stock.sold_again']);
    expectLedgerToMatch();
});

it('adds new goods once, and takes them back', function (): void {
    $milk = goods($this->place);
    $me = vendorPortal($this->shop);
    typeStock($me, $milk, 4);
    $me->postJson(MY_STOCK."/{$milk->id}/mark-sold-out")->assertNoContent();
    $add = fn (int $pieces, string $key, bool $sell = false) => $me->postJson(MY_STOCK."/{$milk->id}/add", ['pieces' => $pieces, 'sell_again' => $sell, 'idempotency_key' => $key]);

    $id = $add(20, 'one', true)->assertCreated()->assertJsonPath('data.sold_again', true)->json('data.id');
    $add(20, 'one', true)->assertCreated()->assertJsonPath('data.id', $id);
    $add(21, 'one')->assertConflict()->assertJsonPath('code', 'IDEMPOTENCY_KEY_REUSED');
    $add(99_990, 'two')->assertConflict()->assertJsonPath('code', 'STOCK_TOO_LARGE');
    expect(stockRow($me, $milk))->toMatchArray(['on_hand' => 24, 'status' => 'in_stock']);

    $undo = "/vendor/v1/inventory/additions/{$id}/undo";
    promise($milk, 10);
    $me->postJson($undo)->assertConflict()->assertJsonPath('code', 'GOODS_IN_ORDERS');
    packed(shelfItem($milk), 0 + 1, 10);
    $me->postJson($undo)->assertOk()->assertJsonPath('data.undone', true);
    $me->postJson($undo)->assertOk();
    expect(stockRow($me, $milk))->toMatchArray(['on_hand' => 3, 'status' => 'sold_out'])
        ->and(ledgerOf(shelfItem($milk)))->toBe([['adjust', 4, 4, 'Kavya Shetty'], ['receive', 20, 24, 'Kavya Shetty'], ['sale', -1, 23, 'Ravi Kumar'], ['adjust', -20, 3, 'Kavya Shetty']]);

    // Not after somebody typed what is really there, and not after 15 minutes.
    $later = $add(5, 'three')->json('data.id');
    typeStock($me, $milk, 7, 8);
    $me->postJson("/vendor/v1/inventory/additions/{$later}/undo")->assertConflict()->assertJsonPath('code', 'GOODS_UNDO_TOO_LATE');
    $last = $add(5, 'four')->json('data.id');
    $this->travel(16)->minutes();
    $me->postJson("/vendor/v1/inventory/additions/{$last}/undo")->assertConflict()->assertJsonPath('code', 'GOODS_UNDO_TOO_LATE');
    expectLedgerToMatch();
});

it('shows the history with who and why', function (): void {
    $milk = goods($this->place);
    $me = vendorPortal($this->shop);
    typeStock($me, $milk, 10);
    packed(shelfItem($milk), 3);
    $me->postJson(MY_STOCK."/{$milk->id}/add", ['pieces' => 6, 'idempotency_key' => 'k'])->assertCreated();

    $page = $me->getJson(MY_STOCK."/{$milk->id}/history?per_page=2")->assertOk()->assertJsonCount(2, 'data');
    expect($page->json('data.0'))->toMatchArray(['type' => 'receive', 'source' => 'new_goods', 'pieces' => 6, 'on_hand_after' => 13, 'by_name' => 'Kavya Shetty', 'store_name' => null])
        ->and($page->json('data.1'))->toMatchArray(['type' => 'sale', 'source' => 'order', 'number' => 'QC-TEST-7', 'pieces' => -3, 'on_hand_after' => 7]);
    $me->getJson(MY_STOCK."/{$milk->id}/history?per_page=2&cursor=".$page->json('meta.next_cursor'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.source', 'by_hand');
    $me->getJson(MY_STOCK."/{$milk->id}/reserved")->assertOk()->assertJsonCount(0, 'data');
});

it('filters the list, and counts the tabs without the search', function (): void {
    $second = VendorLocation::factory()->open()->create(['vendor_id' => $this->shop->id]);
    [$apple, $bread, $curd, $dal] = array_map(fn (string $name) => goods($this->place, $name), ['Apple', 'Bread', 'Curd', 'Dal']);
    $far = goods($second, 'Eggs');
    $me = vendorPortal($this->shop);
    typeStock($me, $apple, 5);
    typeStock($me, $bread, 0);
    typeStock($me, $curd, 50);
    typeStock($me, $far, 1);
    $me->putJson(MY_STOCK.'/levels', ['levels' => [['listing_id' => $apple->id, 'low_at' => 5], ['listing_id' => $curd->id, 'low_at' => 5]]])->assertOk()->assertJsonPath('data.saved', 2);

    $names = fn (string $query): array => array_column($me->getJson(MY_STOCK.$query)->assertOk()->json('data'), 'product');
    expect($names(''))->toBe(['Apple', 'Bread', 'Curd', 'Dal', 'Eggs'])
        ->and($names("?location_id={$this->place->id}&status=low"))->toBe(['Apple'])
        ->and($names('?status=out'))->toBe(['Bread'])
        ->and($names('?status=not_counted'))->toBe(['Dal'])
        ->and($names('?status=no_level'))->toBe(['Bread', 'Dal', 'Eggs'])
        ->and($names('?search=cur'))->toBe(['Curd'])
        ->and($names('?per_page=2&page=2'))->toBe(['Curd', 'Dal']);
    $me->getJson(MY_STOCK."?location_id={$this->place->id}&search=curd")->assertJsonPath('meta.total', 1)
        ->assertJsonPath('meta.status_counts', ['all' => 4, 'low' => 1, 'out' => 1, 'not_counted' => 1, 'low_stock' => 2])->assertJsonPath('meta.without_level', 2);
});

it('lists low stock, the emptiest first', function (): void {
    $names = ['Almost', 'Half', 'Marked', 'None', 'Paused', 'Plenty', 'Uncounted'];
    $goods = array_combine($names, array_map(fn (string $name) => goods($this->place, $name), $names));
    $me = vendorPortal($this->shop);
    foreach (['Almost' => 1, 'Half' => 10, 'Marked' => 40, 'None' => 0, 'Paused' => 0, 'Plenty' => 21] as $name => $pieces) {
        typeStock($me, $goods[$name], $pieces);
    }
    // Exactly at the level counts.
    $me->putJson(MY_STOCK.'/levels', ['levels' => [['listing_id' => $goods['Almost']->id, 'low_at' => 20], ['listing_id' => $goods['Half']->id, 'low_at' => 10], ['listing_id' => $goods['Plenty']->id, 'low_at' => 20]]])->assertOk();
    $me->postJson(MY_STOCK."/{$goods['Marked']->id}/mark-sold-out")->assertNoContent();
    $goods['Paused']->update(['paused_at' => now()]);

    $page = $me->getJson(MY_LOW_STOCK)->assertOk()->assertJsonPath('meta.status_counts', ['all' => 4, 'out' => 2, 'low' => 2])->assertJsonPath('meta.without_level', 4);
    expect(array_column($page->json('data'), 'product'))->toBe(['Marked', 'None', 'Almost', 'Half'])
        ->and(array_column($me->getJson(MY_LOW_STOCK.'?status=low')->json('data'), 'product'))->toBe(['Almost', 'Half']);
});

it('sets levels all or nothing, also at all locations', function (): void {
    $second = VendorLocation::factory()->open()->create(['vendor_id' => $this->shop->id]);
    $here = goods($this->place);
    $there = listing($this->shop, $here->variant->product, $second);
    $bread = goods($this->place, 'Bread');
    $me = vendorPortal($this->shop);
    $me->putJson(MY_STOCK.'/levels', ['levels' => [['listing_id' => $here->id, 'low_at' => 7]], 'all_locations' => true])->assertOk()->assertJsonPath('data.saved', 2);
    expect(stockRow($me, $there)['low_at'])->toBe(7);

    $me->putJson(MY_STOCK.'/levels', ['levels' => [['listing_id' => $here->id, 'low_at' => null], ['listing_id' => (string) Str::ulid(), 'low_at' => 7]]])->assertNotFound()->assertJsonPath('code', 'LISTING_NOT_FOUND');
    $bread->variant->product->update(['status' => 'hidden']);
    $me->putJson(MY_STOCK.'/levels', ['levels' => [['listing_id' => $here->id, 'low_at' => null], ['listing_id' => $bread->id, 'low_at' => 7]]])->assertConflict()->assertJsonPath('code', 'LISTING_STOPPED');
    expect(stockRow($me, $here)['low_at'])->toBe(7);
    $me->putJson(MY_STOCK.'/levels', ['levels' => [['listing_id' => $here->id, 'low_at' => null]]])->assertOk();
    expect(stockRow($me, $here)['low_at'])->toBeNull()->and(stockRow($me, $there)['low_at'])->toBe(7);
});

it('takes the pieces out of the ledger when the vendor takes a product off its list', function (): void {
    $milk = goods($this->place);
    $me = vendorPortal($this->shop);
    typeStock($me, $milk, 10);
    $item = shelfItem($milk);
    $me->putJson(MY_STOCK.'/levels', ['levels' => [['listing_id' => $milk->id, 'low_at' => 7]]])->assertOk();
    $me->postJson(LISTINGS.'/remove', ['listing_ids' => [$milk->id]])->assertSuccessful();

    expect(stockOf($item))->toBe([0, 0])->and($item->listing_id)->toBeNull()->and(ledgerOf($item))->toBe([['adjust', 10, 10, 'Kavya Shetty'], ['adjust', -10, 0, 'Kavya Shetty']])
        ->and(DB::table('inventory.listing_levels')->count())->toBe(0);
    $again = listing($this->shop, $milk->variant->product, $this->place);
    typeStock($me, $again, 3)->assertJsonPath('data.done', [$again->id]);
    expect(shelfItem($again)->id)->not->toBe($item->id);
    expectLedgerToMatch();
});

it('lets vendors with stock in our dark stores look and set levels only', function (): void {
    $vendor = Vendor::factory()->create(['city_id' => priceCity()->id, 'delivery_mode' => 'dark_store_stock']);
    [$one, $two] = [priceStore(), priceStore()];
    $one->update(['name' => 'Indiranagar']);
    $two->update(['name' => 'HSR Layout']);
    $rice = listing($vendor, packOf(name: 'Rice')->product, null);
    goodsInOurStore($rice, $one, 80);
    goodsInOurStore($rice, $two, 40);
    $me = vendorPortal($vendor);

    $row = stockRow($me, $rice);
    expect($row)->toMatchArray(['location_id' => null, 'on_hand' => 120, 'to_sell' => 120, 'status' => 'in_stock'])
        ->and(array_map(fn (array $store): array => [$store['name'], $store['on_hand']], $row['stores']))->toBe([['HSR Layout', 40], ['Indiranagar', 80]]);
    $me->getJson(MY_STOCK."?store_id={$two->id}")->assertOk()->assertJsonPath('data.0.on_hand', 40);

    typeStockRefused($me, $rice);
    $me->putJson(MY_STOCK.'/levels', ['levels' => [['listing_id' => $rice->id, 'low_at' => 120]]])->assertOk();
    $me->getJson(MY_LOW_STOCK)->assertOk()->assertJsonPath('data.0.listing_id', $rice->id);
    // Our own staff did it: vendors don't see who.
    $me->getJson(MY_STOCK."/{$rice->id}/history?store_id={$one->id}")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.store_name', 'Indiranagar')->assertJsonPath('data.0.by_name', null);
    $me->getJson(LISTINGS)->assertOk()->assertJsonPath('data.0.stock', 120);
    // Not on the screens for our own goods.
    stockStaff()->getJson(STOCK."?store_id={$one->id}")->assertOk()->assertJsonCount(0, 'data');
    expectLedgerToMatch();
});

function typeStockRefused($me, $listing): void
{
    $one = MY_STOCK."/{$listing->id}";
    $calls = [[MY_STOCK, ['counts' => [['listing_id' => $listing->id, 'on_hand' => 1, 'seen_on_hand' => 120]]]], ["{$one}/mark-sold-out", []], ["{$one}/sell-again", []], ["{$one}/add", ['pieces' => 1, 'idempotency_key' => 'k']]];
    foreach ($calls as [$url, $body]) {
        $me->postJson($url, $body)->assertConflict()->assertJsonPath('code', 'STOCK_COUNTED_BY_US');
    }
}

it('keeps goods in our stores when the vendor takes the product off its list, and gives them back', function (): void {
    $vendor = Vendor::factory()->create(['city_id' => priceCity()->id, 'delivery_mode' => 'dark_store_stock']);
    $rice = listing($vendor, packOf(name: 'Rice')->product, null);
    $item = goodsInOurStore($rice, priceStore(), 80);
    $me = vendorPortal($vendor);
    $me->postJson(LISTINGS.'/remove', ['listing_ids' => [$rice->id]])->assertSuccessful();
    expect(stockOf($item))->toBe([80, 0])->and($item->listing_id)->toBeNull();
    $me->postJson(LISTINGS, ['product_id' => $rice->variant->product_id, 'pack_size_ids' => [$rice->variant_id]])->assertSuccessful();
    expect($item->refresh()->listing_id)->not->toBeNull();
    $me->getJson(LISTINGS)->assertOk()->assertJsonPath('data.0.stock', 80);
});

<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Partners\Contracts\ProductGroup;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use Database\Factories\ProductFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

/*
 * KAN-408 (CAT-B4.1): what a vendor sells, per pack size and location, under /vendor/v1/catalog/listings.
 */

require_once __DIR__.'/../../Support/catalog.php';
require_once __DIR__.'/../../Support/products.php';
require_once __DIR__.'/../../Support/partners.php';
require_once __DIR__.'/../../Support/listings.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    listingNumbers();
    $this->vendor = Vendor::factory()->create();
    $this->shop = VendorLocation::factory()->open()->create(['vendor_id' => $this->vendor->id]);
    $this->second = VendorLocation::factory()->create(['vendor_id' => $this->vendor->id]);
});

it('needs a signed-in owner or manager', function (): void {
    $one = LISTINGS.'/'.listing($this->vendor, milk(), $this->shop)->id;
    $calls = [['GET', LISTINGS], ['POST', LISTINGS], ['POST', LISTINGS.'/copy'], ['POST', LISTINGS.'/pause'], ['POST', LISTINGS.'/resume'], ['POST', LISTINGS.'/remove'],
        ['GET', $one], ['POST', "{$one}/pause"], ['POST', "{$one}/resume"], ['DELETE', $one],
        ['GET', '/vendor/v1/catalog/products'], ['GET', '/vendor/v1/catalog/categories'], ['GET', '/vendor/v1/catalog/brands']];

    foreach ($calls as [$method, $url]) {
        $this->json($method, $url)->assertUnauthorized();
    }
    $packer = vendorPortal($this->vendor, 'packer');
    foreach ($calls as [$method, $url]) {
        $packer->json($method, $url)->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
    }
    vendorPortal($this->vendor, 'manager')->postJson("{$one}/pause")->assertOk()->assertJsonPath('data.paused.by_you', true);
    expect(VendorListing::query()->count())->toBe(1);
});

it('never shows or changes a listing of another vendor', function (): void {
    $other = Vendor::factory()->create();
    $place = VendorLocation::factory()->open()->create(['vendor_id' => $other->id]);
    $product = milk();
    $foreign = listing($other, $product, $place, 2700, 5);
    $me = vendorPortal($this->vendor);

    $me->getJson(LISTINGS)->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.status_counts.all', 0);
    $me->getJson(LISTINGS."?location_id={$place->id}")->assertOk()->assertJsonCount(0, 'data');
    foreach ([['GET', ''], ['POST', '/pause'], ['POST', '/resume'], ['DELETE', '']] as [$method, $action]) {
        $me->json($method, LISTINGS."/{$foreign->id}{$action}")->assertNotFound();
    }
    foreach (['pause', 'resume', 'remove'] as $action) {
        $me->postJson(LISTINGS."/{$action}", ['listing_ids' => [$foreign->id]])->assertOk()
            ->assertJsonPath('data.done', [])->assertJsonPath('data.failed.0.code', 'NOT_FOUND');
    }
    $me->postJson(LISTINGS.'/copy', ['listing_ids' => [$foreign->id], 'location_ids' => [$this->shop->id]])->assertOk()
        ->assertJsonPath('data.added', [])->assertJsonPath('data.failed.0.code', 'NOT_FOUND');

    // Not at the location of someone else, and a vendor id in the body does nothing.
    $body = ['product_id' => $product->id, 'pack_size_ids' => [$product->variants[0]->id], 'vendor_id' => $other->id];
    expect(catalogErrors($me->postJson(LISTINGS, [...$body, 'location_ids' => [$place->id]])))->toHaveKey('location_ids');
    expect(catalogErrors($me->postJson(LISTINGS.'/copy', ['listing_ids' => [$foreign->id], 'location_ids' => [$place->id]])))->toHaveKey('location_ids');
    $me->postJson(LISTINGS, [...$body, 'location_ids' => [$this->shop->id]])->assertCreated();

    expect(VendorListing::query()->where('vendor_id', $other->id)->count())->toBe(1)
        ->and(VendorListing::query()->where('vendor_id', $this->vendor->id)->sole()->location_id)->toBe($this->shop->id)
        ->and($foreign->refresh()->paused_at)->toBeNull();
});

it('adds each size at each location once', function (): void {
    $product = milk();
    $litre = ProductFactory::addPackSize($product, ['size' => 1, 'unit' => 'l']);
    $sizes = [$product->variants[0]->id, $litre->id];
    $me = vendorPortal($this->vendor);

    $me->postJson(LISTINGS, ['product_id' => $product->id, 'pack_size_ids' => [$litre->id], 'location_ids' => [$this->shop->id]])
        ->assertCreated()
        ->assertJsonPath('data.0.product.name', 'Toned milk')
        ->assertJsonPath('data.0.pack_size.label', '1 l')
        ->assertJsonPath('data.0.status', 'to_finish')
        ->assertJsonPath('data.0.price_paise', null)
        ->assertJsonPath('data.0.stock', null)
        ->assertJsonPath('data.0.out_of_stock', false);

    $body = ['product_id' => strtoupper($product->id), 'pack_size_ids' => $sizes, 'location_ids' => [$this->shop->id, $this->second->id]];
    $me->postJson(LISTINGS, $body)->assertCreated()->assertJsonCount(4, 'data')->assertJsonPath('meta', ['added' => 3, 'already_there' => 1]);
    $me->postJson(LISTINGS, $body)->assertOk()->assertJsonCount(4, 'data')->assertJsonPath('meta', ['added' => 0, 'already_there' => 4]);

    expect(VendorListing::query()->count())->toBe(4)
        ->and(VendorListing::query()->first()->added_by_name)->toBe('Kavya Shetty')
        ->and(array_map(fn (array $event): array => [$event['change'], count($event['listings'])], listingEvents()))->toBe([['added', 1], ['added', 3]])
        ->and(AuditEntry::query()->where('action', 'vendor_listing.added')->count())->toBe(2);
});

it('says what is wrong with a new listing', function (): void {
    $product = milk();
    $hiddenSize = ProductFactory::addPackSize($product, ['size' => 1, 'unit' => 'l', 'status' => 'hidden']);
    $me = vendorPortal($this->vendor);
    $add = fn (array $changes) => $me->postJson(LISTINGS, ['product_id' => $product->id, 'pack_size_ids' => [$product->variants[0]->id], 'location_ids' => [$this->shop->id], ...$changes]);

    expect(array_keys(catalogErrors($me->postJson(LISTINGS, []))))->toBe(['pack_size_ids', 'product_id'])
        ->and(catalogErrors($add(['location_ids' => []])))->toHaveKey('location_ids')
        ->and(catalogErrors($add(['pack_size_ids' => [$product->variants[0]->id, $hiddenSize->id]])))->toHaveKey('pack_size_ids.1')
        ->and(catalogErrors($add(['pack_size_ids' => [milk('Curd')->variants[0]->id]])))->toHaveKey('pack_size_ids.0');
    $add(['product_id' => strtolower((string) Str::ulid())])->assertNotFound();

    $product->update(['status' => 'draft']);
    $add([])->assertNotFound();
    $product->update(['status' => 'hidden']);
    $add([])->assertConflict()->assertJsonPath('code', 'PRODUCT_NOT_ON_SALE');
    $product->update(['status' => 'active']);

    config(['catalog.vendors.max_listings' => 1]);
    $add(['location_ids' => [$this->shop->id, $this->second->id]])->assertConflict()->assertJsonPath('code', 'LISTING_LIMIT_REACHED');
    expect(VendorListing::query()->count())->toBe(0);
    $add([])->assertCreated();
    $add([])->assertOk();
});

it('lets a vendor sell only its own product groups, and medicines only with a valid licence', function (): void {
    $syrup = milk('Cough drops', ['category_id' => shelf('Cough', 'basic_medicines', false)->id]);
    $body = ['product_id' => $syrup->id, 'pack_size_ids' => [$syrup->variants[0]->id], 'location_ids' => [$this->shop->id]];
    $me = vendorPortal($this->vendor);

    $me->postJson(LISTINGS, $body)->assertForbidden()->assertJsonPath('code', 'VENDOR_GROUP_NOT_ALLOWED');
    $this->vendor->update(['sells' => [ProductGroup::Dairy, ProductGroup::BasicMedicines], 'drug_licence_number' => 'KA-1', 'drug_licence_valid_until' => now()->subDays(2)]);
    $me->postJson(LISTINGS, $body)->assertForbidden()->assertJsonPath('code', 'DRUG_LICENCE_NOT_VALID');
    $this->vendor->update(['drug_licence_valid_until' => now()->addYear()]);
    $id = $me->postJson(LISTINGS, $body)->assertCreated()->json('data.0.id');

    // The licence ends, then our staff take the group away.
    $this->vendor->update(['drug_licence_valid_until' => now()->subDays(2)]);
    $me->getJson(LISTINGS."/{$id}")->assertOk()->assertJsonPath('data.status', 'stopped')->assertJsonPath('data.stopped_because', 'drug_licence');
    $this->vendor->update(['sells' => [ProductGroup::Dairy]]);
    $me->getJson(LISTINGS."/{$id}")->assertOk()->assertJsonPath('data.stopped_because', 'product_group');
});

it('shows the right status and counts', function (): void {
    $live = listing($this->vendor, milk('Butter'), $this->shop, 5000, 3);
    $soldOut = listing($this->vendor, milk('Curd'), $this->shop, 4000, 0);
    $paused = listing($this->vendor, milk('Ghee'), $this->shop, 9000, 3, ['paused_at' => now(), 'paused_by_name' => 'Imran']);
    $noStock = listing($this->vendor, milk('Lassi'), $this->shop, 2000);
    $hidden = milk('Paneer');
    $stopped = listing($this->vendor, $hidden, $this->shop, 8000, 3);
    $hidden->update(['status' => 'hidden']);
    listing($this->vendor, milk('Khoa'), $this->second, 5000, 1);
    $me = vendorPortal($this->vendor);

    $rows = $me->getJson(LISTINGS."?location_id={$this->shop->id}")->assertOk()
        ->assertJsonPath('meta.status_counts', ['all' => 5, 'live' => 2, 'paused' => 1, 'to_finish' => 1, 'stopped' => 1])
        ->assertJsonPath('meta.waiting_requests', 0)->json('data');
    expect(array_column($rows, 'status', 'id'))->toBe([$live->id => 'live', $soldOut->id => 'live', $paused->id => 'paused', $noStock->id => 'to_finish', $stopped->id => 'stopped'])
        ->and($rows[1]['out_of_stock'])->toBeTrue()
        ->and($rows[0]['price_paise'])->toBe(5000)
        ->and($rows[2]['paused'])->toMatchArray(['by_name' => 'Imran', 'by_you' => false])
        ->and($rows[4]['stopped_because'])->toBe('product');
    $me->getJson(LISTINGS)->assertJsonPath('meta.status_counts.all', 6);
    $me->getJson(LISTINGS.'?status=paused')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $paused->id);
    expect(catalogErrors($me->getJson(LISTINGS.'?status=nope')))->toHaveKey('status');
});

it('stops a listing when the brand, category or size is hidden', function (string $what, string $reason): void {
    $product = milk();
    $listing = listing($this->vendor, $product, $this->shop, 5000, 3);
    match ($what) {
        'brand' => $product->brand->update(['status' => CatalogStatus::Hidden]),
        'size' => $product->variants[0]->update(['status' => 'hidden']),
        'main' => $product->category->newQuery()->findOrFail($product->category->parent_id)->update(['status' => CatalogStatus::Hidden]),
    };

    vendorPortal($this->vendor)->getJson(LISTINGS."/{$listing->id}")->assertOk()->assertJsonPath('data.status', 'stopped')->assertJsonPath('data.stopped_because', $reason);
})->with([['brand', 'brand'], ['size', 'pack_size'], ['main', 'category']]);

it('finds listings by words, size, barcode and category', function (): void {
    $milk = milk('Toned milk');
    $milk->variants[0]->update(['barcode' => '8901262010016']);
    $milk->brand->update(['name' => 'Amul']);
    listing($this->vendor, $milk, $this->shop);
    listing($this->vendor, milk('Gold 100% milk'), $this->shop);
    listing($this->vendor, milk('Rice', ['category_id' => shelf('Rice', 'grocery')->id]), $this->shop);
    $me = vendorPortal($this->vendor);
    $names = fn (string $query): array => array_column(array_column($me->getJson(LISTINGS."?{$query}")->assertOk()->json('data'), 'product'), 'name');

    expect($names(''))->toBe(['Gold 100% milk', 'Rice', 'Toned milk'])
        ->and($names('search=milk%20AMUL'))->toBe(['Toned milk'])
        ->and($names('search=toned%20500%20ml'))->toBe(['Toned milk'])
        ->and($names('search=toned%20500ml'))->toBe(['Toned milk'])
        ->and($names('search=890126'))->toBe(['Toned milk'])
        ->and($names('search=08901262010016'))->toBe(['Toned milk'])
        ->and($names('search=%25'))->toBe(['Gold 100% milk'])
        ->and($names('search=nothing'))->toBe([])
        ->and($names('category_id='.shelf('Rice')->parent_id))->toBe(['Rice'])
        ->and($names('category_id='.strtolower((string) Str::ulid())))->toBe([]);
});

it('pauses and resumes, and a repeat changes nothing', function (): void {
    $listing = listing($this->vendor, milk(), $this->shop, 5000, 3);
    $me = vendorPortal($this->vendor);
    $path = LISTINGS."/{$listing->id}";

    $me->postJson("{$path}/pause")->assertOk()->assertJsonPath('data.status', 'paused')->assertJsonPath('data.paused.by_name', 'Kavya Shetty');
    $me->postJson("{$path}/pause")->assertOk()->assertJsonPath('data.status', 'paused');
    $me->postJson("{$path}/resume")->assertOk()->assertJsonPath('data.status', 'live')->assertJsonPath('data.paused', null);
    $me->postJson("{$path}/resume")->assertOk()->assertJsonPath('data.status', 'live');

    expect(array_column(listingEvents(), 'change'))->toBe(['paused', 'resumed'])
        ->and(AuditEntry::query()->whereIn('action', ['vendor_listing.paused', 'vendor_listing.resumed'])->where('subject_id', $listing->id)->count())->toBe(2);
});

it('does not put a product on sale that we stopped', function (): void {
    $product = milk();
    $listing = listing($this->vendor, $product, $this->shop, 5000, 3, ['paused_at' => now()]);
    $product->update(['status' => 'hidden']);

    vendorPortal($this->vendor)->postJson(LISTINGS."/{$listing->id}/resume")->assertConflict()
        ->assertJsonPath('code', 'LISTING_STOPPED')->assertJsonPath('stopped_because', 'product');
    expect($listing->refresh()->paused_at)->not->toBeNull();
});

it('removes a listing, but not with an open order', function (): void {
    $product = milk();
    $listing = listing($this->vendor, $product, $this->shop, 5000, 3);
    $other = listing($this->vendor, $product, $this->second);
    listingNumbers()->orders[$listing->id] = 2;
    $me = vendorPortal($this->vendor);

    $me->getJson(LISTINGS."/{$listing->id}")->assertJsonPath('data.also_at', [['listing_id' => $other->id, 'location_id' => $this->second->id]]);
    $me->deleteJson(LISTINGS."/{$listing->id}")->assertConflict()->assertJsonPath('code', 'LISTING_HAS_OPEN_ORDERS')->assertJsonPath('open_orders', 2);
    listingNumbers()->orders = [];
    $me->deleteJson(LISTINGS."/{$listing->id}")->assertNoContent();
    $me->deleteJson(LISTINGS."/{$listing->id}")->assertNotFound();

    expect(VendorListing::query()->pluck('id')->all())->toBe([$other->id])
        ->and(listingEvents()[0])->toMatchArray(['vendor_id' => $this->vendor->id, 'change' => 'removed',
            'listings' => [['id' => $listing->id, 'location_id' => $this->shop->id, 'pack_size_id' => $listing->variant_id]]]);
});

it('changes many at once and names the ones that failed', function (): void {
    $one = listing($this->vendor, milk('Butter'), $this->shop, 5000, 3);
    $two = listing($this->vendor, milk('Curd'), $this->shop, 5000, 3);
    $hidden = milk('Ghee');
    $three = listing($this->vendor, $hidden, $this->shop, 5000, 3);
    $me = vendorPortal($this->vendor);
    $ids = [$one->id, $two->id, $three->id];

    $me->postJson(LISTINGS.'/pause', ['listing_ids' => $ids])->assertOk()->assertExactJson(['data' => ['done' => $ids, 'failed' => []]]);
    $hidden->update(['status' => 'hidden']);
    $me->postJson(LISTINGS.'/resume', ['listing_ids' => $ids])->assertOk()->assertJsonPath('data.done', [$one->id, $two->id])
        ->assertJsonPath('data.failed.0.listing_id', $three->id)->assertJsonPath('data.failed.0.code', 'LISTING_STOPPED');
    listingNumbers()->orders[$two->id] = 1;
    $me->postJson(LISTINGS.'/remove', ['listing_ids' => $ids])->assertOk()->assertJsonPath('data.done', [$one->id, $three->id])
        ->assertJsonPath('data.failed.0.code', 'LISTING_HAS_OPEN_ORDERS');
    expect(VendorListing::query()->pluck('id')->all())->toBe([$two->id])
        ->and(array_map(fn (array $event): int => count($event['listings']), listingEvents()))->toBe([3, 2, 2])
        ->and(catalogErrors($me->postJson(LISTINGS.'/pause', ['listing_ids' => []])))->toHaveKey('listing_ids')
        ->and(catalogErrors($me->postJson(LISTINGS.'/pause', ['listing_ids' => array_fill(0, 101, $two->id)])))->toHaveKey('listing_ids');
});

it('copies products to other locations', function (): void {
    $milk = milk('Butter');
    $from = listing($this->vendor, $milk, $this->shop, 5000, 3);
    $there = listing($this->vendor, milk('Curd'), $this->shop);
    VendorListing::query()->create(['vendor_id' => $this->vendor->id, 'location_id' => $this->second->id, 'variant_id' => $there->variant_id]);
    $hidden = milk('Ghee', ['status' => 'hidden']);
    $stopped = listing($this->vendor, $hidden, $this->shop);

    $copied = vendorPortal($this->vendor)->postJson(LISTINGS.'/copy', ['listing_ids' => [$from->id, $there->id, $stopped->id], 'location_ids' => [$this->second->id]])
        ->assertOk()->assertJsonCount(1, 'data.added')->assertJsonPath('data.added.0.copied_from', $from->id)
        ->assertJsonPath('data.already_there', 1)->assertJsonPath('data.failed.0.code', 'LISTING_STOPPED')->json('data.added.0.listing_id');

    $new = VendorListing::query()->findOrFail($copied);
    expect($new->location_id)->toBe($this->second->id)->and($new->variant_id)->toBe($from->variant_id)->and($new->price_set_at)->toBeNull();
});

it('has no locations for a vendor with stock in our dark store', function (): void {
    $product = milk();
    $old = listing($this->vendor, $product, $this->shop, 5000, 3);
    $this->vendor->update(['delivery_mode' => DeliveryMode::DarkStoreStock]);
    $me = vendorPortal($this->vendor);
    $body = ['product_id' => $product->id, 'pack_size_ids' => [$product->variants[0]->id]];

    expect(catalogErrors($me->postJson(LISTINGS, [...$body, 'location_ids' => [$this->shop->id]])))->toHaveKey('location_ids');
    $new = $me->postJson(LISTINGS, $body)->assertCreated()->assertJsonPath('data.0.location_id', null)->json('data.0.id');
    $me->postJson(LISTINGS, $body)->assertOk();
    $me->getJson(LISTINGS)->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $new);
    $me->postJson(LISTINGS.'/copy', ['listing_ids' => [$new], 'location_ids' => [$this->shop->id]])->assertConflict()->assertJsonPath('code', 'LISTING_WITHOUT_LOCATION');

    // Back to its own shops: the old listing is there again.
    $this->vendor->update(['delivery_mode' => DeliveryMode::OwnDelivery]);
    $me->getJson(LISTINGS)->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $old->id)->assertJsonPath('data.0.status', 'live');
});

it('removes the listings of a location the vendor removes', function (): void {
    $product = milk();
    listing($this->vendor, $product, $this->second);
    $stays = listing($this->vendor, $product, $this->shop);

    vendorPortal($this->vendor)->deleteJson(locationPath($this->second))->assertNoContent();

    expect(VendorListing::query()->pluck('id')->all())->toBe([$stays->id])
        ->and(listingEvents()[0]['change'])->toBe('removed')
        ->and(AuditEntry::query()->where('action', 'vendor_listing.removed_with_location')->count())->toBe(1);
});

<?php

declare(strict_types=1);

use App\Modules\Catalog\Contracts\Listings\FindsListingPrices;
use App\Modules\Notifications\Contracts\SmsSender;
use App\Modules\Partners\Domain\Models\VendorLocation;
use App\Modules\Pricing\Domain\Enums\MrpRequestStatus;
use App\Modules\Pricing\Domain\Models\MrpRequest;
use App\Modules\Pricing\Domain\Models\PriceChange;
use App\Modules\Pricing\Domain\Models\PriceLimit;
use App\Modules\Pricing\Domain\Models\VendorPrice;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Fakes\FakeSmsSender;

/*
 * KAN-441 / KAN-471: a vendor's own prices under /vendor/v1/pricing, and requests for a new MRP.
 */

require_once __DIR__.'/../../Support/pricing.php';

uses(RefreshDatabase::class);

const MRP_REQUESTS = '/vendor/v1/pricing/mrp-requests';

beforeEach(function (): void {
    useOwnLocalDisk();
    app()->instance(SmsSender::class, $this->sms = new FakeSmsSender);
    $this->place = pricingVendor();
    $this->shop = $this->place->vendor;
});

afterEach(fn () => deleteOwnLocalDisk());

it('needs an owner or manager', function (): void {
    $size = packOf();
    $listing = listing($this->shop, $size->product, $this->place);
    $calls = [['GET', VENDOR_PRICES], ['POST', VENDOR_PRICES], ['POST', VENDOR_PRICES.'/copy'], ['GET', VENDOR_PRICES."/{$listing->id}/history"], ['GET', MRP_REQUESTS], ['POST', MRP_REQUESTS]];
    foreach ($calls as [$method, $url]) {
        $this->json($method, $url)->assertUnauthorized();
    }
    $packer = vendorPortal($this->shop, 'packer');
    foreach ($calls as [$method, $url]) {
        $packer->json($method, $url)->assertForbidden();
    }
    // Staff tokens are of no use here.
    storeStaff('admin')->getJson(VENDOR_PRICES)->assertUnauthorized();
    vendorPortal($this->shop, 'manager')->getJson(VENDOR_PRICES)->assertOk();
});

it('saves many prices at once, with history and event; a wrong one does not hold up the others', function (): void {
    [$milk, $curd, $butter] = [packOf(5000), packOf(8000, name: 'Curd'), packOf(3800, ['brand_id' => brandWith('max_discount', 20)->id], 'Butter')];
    [$a, $b, $c] = array_map(fn ($size) => listing($this->shop, $size->product, $this->place), [$milk, $curd, $butter]);
    $me = vendorPortal($this->shop);

    $me->getJson(VENDOR_PRICES)->assertOk()->assertJsonPath('meta.status_counts', ['all' => 3, 'no_price' => 3]);
    $me->postJson(VENDOR_PRICES, ['prices' => [
        ['listing_id' => $a->id, 'price_paise' => 4500, 'version' => 0],
        ['listing_id' => $b->id, 'price_paise' => 8001],
        ['listing_id' => $c->id, 'price_paise' => 3000],
    ]])->assertOk()->assertJsonPath('data.done', [$a->id])
        ->assertJsonPath('data.failed.0.code', 'PRICE_ABOVE_MRP')->assertJsonPath('data.failed.1.code', 'PRICE_BELOW_LIMIT')
        ->assertJsonPath('data.failed.1.message', 'Sunrise allows at most 20% off. The lowest price is ₹30.40.');

    $line = PriceChange::query()->sole();
    expect($line->only(['store_id', 'listing_id', 'vendor_id', 'location_id', 'new_price_paise', 'actor_name']))
        ->toBe(['store_id' => null, 'listing_id' => $a->id, 'vendor_id' => $this->shop->id, 'location_id' => $this->place->id, 'new_price_paise' => 4500, 'actor_name' => 'Kavya Shetty'])
        ->and(priceEvents()[0])->toMatchArray(['listing_id' => $a->id, 'vendor_id' => $this->shop->id, 'store_id' => null, 'source' => 'vendor'])
        ->and(app(FindsListingPrices::class)->of([$a->id, $b->id]))->toBe([$a->id => 4500]);
    $me->getJson(VENDOR_PRICES.'?status=no_price')->assertOk()->assertJsonPath('meta.total', 2);
    $me->getJson(VENDOR_PRICES."?listing_id={$a->id}")->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.price_paise', 4500)->assertJsonPath('data.0.percent_off', 10)->assertJsonPath('data.0.lowest_price_paise', 2000)->assertJsonPath('data.0.version', 1);

    // The listing leaves "price missing" in the catalog of the vendor.
    expect($me->getJson('/vendor/v1/catalog/listings')->assertOk()->json('data.*.price_paise'))->toContain(4500);

    $again = fn (array $fields) => $me->postJson(VENDOR_PRICES, ['prices' => [['listing_id' => $a->id, ...$fields]]])->assertOk()->json('data.failed.0.code');
    expect($again(['price_paise' => 4400, 'version' => 0]))->toBe('PRICE_VERSION_CONFLICT')
        ->and($again(['price_paise' => 2100, 'version' => 1]))->toBe('PRICE_NEEDS_CONFIRMATION')
        ->and($again(['price_paise' => 1999]))->toBe('PRICE_BELOW_LIMIT')
        ->and(VendorPrice::query()->sole()->price_paise)->toBe(4500);
    expect(storeErrors($me->postJson(VENDOR_PRICES, ['prices' => [['listing_id' => $a->id, 'price_paise' => 0]]])))->toHaveKey('prices.0.price_paise');
});

it('never shows or changes a price of another vendor', function (): void {
    $theirs = pricingVendor();
    $size = packOf();
    $mine = listing($this->shop, $size->product, $this->place);
    $other = listing($theirs->vendor, $size->product, $theirs);
    vendorPortal($theirs->vendor)->postJson(VENDOR_PRICES, ['prices' => [['listing_id' => $other->id, 'price_paise' => 4700]]])->assertOk()->assertJsonCount(1, 'data.done');
    $me = vendorPortal($this->shop);

    $list = $me->getJson(VENDOR_PRICES)->assertOk();
    expect($list->json('data.*.listing_id'))->toBe([$mine->id])->and($list->getContent())->not->toContain('4700')->not->toContain($theirs->vendor_id);
    $me->getJson(VENDOR_PRICES."?listing_id={$other->id}")->assertOk()->assertJsonCount(0, 'data');
    $me->getJson(VENDOR_PRICES."?location_id={$theirs->id}")->assertOk()->assertJsonCount(0, 'data');
    // An id of the vendor in the request does nothing.
    $me->getJson(VENDOR_PRICES."?vendor_id={$theirs->vendor_id}")->assertOk()->assertJsonPath('data.0.listing_id', $mine->id);
    $me->postJson(VENDOR_PRICES, ['vendor_id' => $theirs->vendor_id, 'prices' => [['listing_id' => $other->id, 'price_paise' => 100]], 'confirm_unusual' => true])->assertOk()
        ->assertJsonPath('data.done', [])->assertJsonPath('data.failed.0.code', 'LISTING_NOT_FOUND');
    $me->postJson(VENDOR_PRICES.'/copy', ['listing_ids' => [$other->id], 'location_ids' => [$this->place->id]])->assertOk()->assertJsonPath('data.failed.0.code', 'LISTING_NOT_FOUND');
    $me->getJson(VENDOR_PRICES."/{$other->id}/history")->assertNotFound();
    $me->postJson(MRP_REQUESTS, ['listing_id' => $other->id, 'mrp_paise' => 6000, 'upload_id' => vendorPhoto($me)])->assertNotFound();

    // Nor copy to a location of somebody else.
    $me->postJson(VENDOR_PRICES, ['prices' => [['listing_id' => $mine->id, 'price_paise' => 4600]]])->assertOk();
    $me->postJson(VENDOR_PRICES.'/copy', ['listing_ids' => [$mine->id], 'location_ids' => [$theirs->id]])->assertOk()->assertJsonPath('data.done', []);
    expect(VendorPrice::query()->where('listing_id', $other->id)->sole()->price_paise)->toBe(4700);
});

it('copies prices to other locations and shows the own history', function (): void {
    $second = VendorLocation::factory()->open()->create(['vendor_id' => $this->shop->id]);
    $size = packOf();
    [$here, $there] = [listing($this->shop, $size->product, $this->place), listing($this->shop, $size->product, $second)];
    $me = vendorPortal($this->shop);
    $me->postJson(VENDOR_PRICES, ['prices' => [['listing_id' => $here->id, 'price_paise' => 4500]]])->assertOk();

    $me->postJson(VENDOR_PRICES.'/copy', ['listing_ids' => [$here->id], 'location_ids' => [$this->place->id, $second->id]])->assertOk()->assertJsonPath('data.done', [$there->id])->assertJsonPath('data.failed', []);
    $me->getJson(VENDOR_PRICES."/{$there->id}/history")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.new_price_paise', 4500)->assertJsonPath('data.0.changed_by_name', 'Kavya Shetty')
        ->assertJsonPath('meta.lowest_30_days_paise', 4500);
});

it('uses the limit of the closest category, and the brand when that is stricter', function (): void {
    $size = packOf(10000);
    $listing = listing($this->shop, $size->product, $this->place);
    $me = vendorPortal($this->shop);
    $lowest = fn (): int => $me->getJson(VENDOR_PRICES)->assertOk()->json('data.0.lowest_price_paise');
    expect($lowest())->toBe(4000);
    PriceLimit::query()->create(['category_id' => $size->product->category_id, 'max_discount_percent' => 25]);
    expect($lowest())->toBe(7500);
    $me->postJson(VENDOR_PRICES, ['prices' => [['listing_id' => $listing->id, 'price_paise' => 7499]]])->assertOk()
        ->assertJsonPath('data.failed.0.message', fn (string $text): bool => str_contains($text, '₹75.00'));
    $size->product->brand->update(['price_rule' => 'max_discount', 'max_discount_percent' => 10]);
    expect($lowest())->toBe(9000);
});

it('gives an MRP only brand its price when the listing is added, and drops the price with the listing', function (): void {
    $size = packOf(2800, ['brand_id' => brandWith('mrp_only', name: 'Amul')->id]);
    $me = vendorPortal($this->shop);
    $me->postJson('/vendor/v1/catalog/listings', ['product_id' => $size->product_id, 'pack_size_ids' => [$size->id], 'location_ids' => [$this->place->id]])->assertSuccessful();
    $price = VendorPrice::query()->sole();
    expect($price->price_paise)->toBe(2800);
    $me->postJson(VENDOR_PRICES, ['prices' => [['listing_id' => $price->listing_id, 'price_paise' => 2700]]])->assertOk()->assertJsonPath('data.failed.0.code', 'PRICE_MRP_ONLY');

    $me->deleteJson("/vendor/v1/catalog/listings/{$price->listing_id}")->assertSuccessful();
    expect(VendorPrice::query()->count())->toBe(0)->and(PriceChange::query()->count())->toBe(1);
});

it('lowers prices above a lower MRP and tells the owner by SMS', function (): void {
    $size = packOf(5000);
    $listing = listing($this->shop, $size->product, $this->place);
    $me = vendorPortal($this->shop);
    $me->postJson(VENDOR_PRICES, ['prices' => [['listing_id' => $listing->id, 'price_paise' => 4800]]])->assertOk();
    $this->sms->sent = [];

    changeMrp(storeStaff('super_admin'), $size, 4500);

    expect(VendorPrice::query()->sole()->price_paise)->toBe(4500)->and(priceHistory($size->id))->toBe([[null, 4800, 'vendor'], [4800, 4500, 'mrp']])
        ->and($this->sms->sent)->toHaveCount(1)->and($this->sms->sent[0]['message'])->toContain('is now ₹45.00')->toContain('we lowered it');
});

it('takes a request for a higher MRP and gives all vendors that asked the same answer', function (): void {
    $size = packOf(5000);
    $listing = listing($this->shop, $size->product, $this->place);
    $other = pricingVendor();
    $theirs = listing($other->vendor, $size->product, $other);
    $me = vendorPortal($this->shop);
    $me->postJson(VENDOR_PRICES, ['prices' => [['listing_id' => $listing->id, 'price_paise' => 4800]]])->assertOk();

    $photo = vendorPhoto($me);
    $me->postJson(MRP_REQUESTS, ['listing_id' => $listing->id, 'mrp_paise' => 5000, 'upload_id' => $photo])->assertStatus(409)->assertJsonPath('code', 'MRP_NOT_HIGHER');
    $id = $me->postJson(MRP_REQUESTS, ['listing_id' => $listing->id, 'mrp_paise' => 5500, 'upload_id' => $photo])->assertCreated()->assertJsonPath('data.status', 'waiting')->json('data.id');
    $me->postJson(MRP_REQUESTS, ['listing_id' => $listing->id, 'mrp_paise' => 5600, 'upload_id' => vendorPhoto($me)])->assertStatus(409)->assertJsonPath('code', 'MRP_REQUEST_WAITING');
    $me->getJson(VENDOR_PRICES)->assertJsonPath('data.0.mrp_request.id', $id);
    $neighbour = vendorPortal($other->vendor);
    expect($neighbour->getJson(MRP_REQUESTS)->assertOk()->json('data'))->toBe([]);
    $neighbour->postJson(MRP_REQUESTS, ['listing_id' => $theirs->id, 'mrp_paise' => 5500, 'upload_id' => vendorPhoto($neighbour)])->assertCreated();

    $url = '/admin/v1/pricing/mrp-requests';
    storeStaff('city_head', 'city', [priceCity()->id])->postJson("{$url}/{$id}/approve")->assertForbidden();
    $staff = storeStaff('super_admin');
    $staff->getJson($url)->assertOk()->assertJsonPath('meta.total', 2);
    $seen = $staff->getJson("{$url}/{$id}")->assertOk()->assertJsonPath('data.also_asked_by', [$other->vendor->shop_name]);
    test()->get($seen->json('data.photo_url'))->assertSuccessful();
    $this->sms->sent = [];
    $staff->postJson("{$url}/{$id}/approve")->assertOk()->assertJsonPath('data.status', 'approved');
    $staff->postJson("{$url}/{$id}/approve")->assertStatus(409)->assertJsonPath('code', 'MRP_REQUEST_DECIDED');

    expect($size->refresh()->mrp_paise)->toBe(5500)->and(MrpRequest::query()->where('status', MrpRequestStatus::Approved)->count())->toBe(2)
        ->and(VendorPrice::query()->sole()->price_paise)->toBe(4800)->and($this->sms->sent)->toHaveCount(2);
    vendorPortal($this->shop)->getJson(VENDOR_PRICES)->assertJsonPath('data.0.mrp_paise', 5500)->assertJsonPath('data.0.mrp_went_up', true);
    vendorPortal($this->shop)->postJson(VENDOR_PRICES, ['prices' => [['listing_id' => $listing->id, 'price_paise' => 5400]]])->assertOk()->assertJsonCount(1, 'data.done');
});

it('rejects a request with a reason', function (): void {
    $size = packOf(5000);
    $listing = listing($this->shop, $size->product, $this->place);
    $me = vendorPortal($this->shop);
    $id = $me->postJson(MRP_REQUESTS, ['listing_id' => $listing->id, 'mrp_paise' => 5500, 'upload_id' => vendorPhoto($me)])->assertCreated()->json('data.id');

    $staff = storeStaff('super_admin');
    expect(storeErrors($staff->postJson("/admin/v1/pricing/mrp-requests/{$id}/reject", [])))->toHaveKey('reason');
    $staff->postJson("/admin/v1/pricing/mrp-requests/{$id}/reject", ['reason' => 'photo_not_readable', 'message' => 'Please send a sharp photo.'])->assertOk()->assertJsonPath('data.status', 'rejected');
    vendorPortal($this->shop)->getJson(MRP_REQUESTS)->assertOk()->assertJsonPath('data.0.status', 'rejected')->assertJsonPath('data.0.message', 'Please send a sharp photo.');
    expect($size->refresh()->mrp_paise)->toBe(5000);
});

it('keeps the database itself from holding a vendor price above MRP', function (): void {
    $price = VendorPrice::factory()->create();
    expect(fn () => DB::transaction(fn () => $price->update(['price_paise' => $price->mrp_paise + 1])))->toThrow(QueryException::class);
});

<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Enums\CatalogMatch;
use App\Modules\Catalog\Domain\Models\RequestPhotoUpload;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Notifications\Contracts\SmsSender;
use App\Modules\Partners\Contracts\ProductGroup;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeSmsSender;
use Tests\TestCase;

/*
 * KAN-409 (CAT-B4.2): a vendor asks for a product we don't have, under /vendor/v1/catalog/product-requests. How our staff
 * decide is in ProductRequestsTest.
 */

require_once __DIR__.'/../../Support/catalog.php';
require_once __DIR__.'/../../Support/local-files.php';
require_once __DIR__.'/../../Support/products.php';
require_once __DIR__.'/../../Support/partners.php';
require_once __DIR__.'/../../Support/product-requests.php';
require_once __DIR__.'/../../Support/listings.php';

uses(RefreshDatabase::class);

const ASKED = '/vendor/v1/catalog/product-requests';

beforeEach(function (): void {
    useOwnLocalDisk();
    $this->app->instance(SmsSender::class, $this->sms = new FakeSmsSender);
    $this->vendor = Vendor::factory()->create();
    $this->shop = VendorLocation::factory()->open()->create(['vendor_id' => $this->vendor->id]);
});

afterEach(fn () => deleteOwnLocalDisk());

/** Uploads and checks a photo. Returns the id of the upload. */
function vendorPhoto(TestCase $vendor, ?string $contents = null): string
{
    $link = $vendor->postJson(ASKED.'/uploads', ['file_name' => 'front.jpg', 'content_type' => 'image/jpeg', 'size_bytes' => 1000])->assertCreated()->json('data');
    test()->call('PUT', $link['url'], content: $contents ?? pictureFile())->assertSuccessful();

    return $vendor->postJson(ASKED."/uploads/{$link['id']}/complete")->assertOk()->json('data.id');
}

/** The filled in form: a packed milk of 500 ml, with a front and a back photo. */
function wanted(TestCase $vendor, array $changes = []): array
{
    return [
        'name' => 'Farm milk',
        'brand_name' => 'Hill Farm',
        'unbranded' => false,
        'category_id' => $changes['category_id'] ?? shelf()->id,
        'sold_as' => 'packed',
        'food_type' => 'veg',
        'storage' => 'chilled',
        'shelf_life' => 2,
        'country_of_origin' => 'in',
        'label' => ['maker' => 'Hill Farm, Pune', 'care' => null, 'fssai' => '10012011000123', 'ingredients' => 'Milk.'],
        'sizes' => [['size' => 500, 'unit' => 'ml', 'mrp_paise' => 3000, 'barcode' => '8901262010016']],
        'photos' => $changes['photos'] ?? [['kind' => 'front', 'upload_id' => vendorPhoto($vendor)], ['kind' => 'back', 'upload_id' => vendorPhoto($vendor, pictureFile(900, 1100))]],
        'location_ids' => VendorLocation::query()->where('vendor_id', test()->vendor->id)->pluck('id')->all(),
        'vendor_note' => 'Sells well here.',
        ...$changes,
    ];
}

it('needs a signed-in owner or manager', function (): void {
    $sent = vendorRequest(vendor: $this->vendor);
    $one = ASKED."/{$sent->id}";
    $calls = [['GET', ASKED], ['POST', ASKED], ['POST', ASKED.'/uploads'], ['POST', ASKED."/uploads/{$sent->id}/complete"], ['GET', $one], ['POST', "{$one}/take-back"],
        ['POST', "{$one}/send-again"], ['GET', '/vendor/v1/catalog/product-check'], ['GET', '/vendor/v1/catalog/request-options']];

    foreach ($calls as [$method, $url]) {
        $this->json($method, $url)->assertUnauthorized();
    }
    $packer = vendorPortal($this->vendor, 'packer');
    foreach ($calls as [$method, $url]) {
        $packer->json($method, $url)->assertForbidden();
    }
    $manager = vendorPortal($this->vendor, 'manager', 'Imran Khan');
    $manager->postJson(ASKED, wanted($manager))->assertCreated()->assertJsonPath('data.sent_by', 'Imran Khan');
});

it('never shows or changes a request or photo of another vendor', function (): void {
    $theirs = vendorRequest(['name' => 'Secret pickle']);
    $them = vendorPortal(Vendor::query()->findOrFail($theirs->vendor_id));
    $upload = vendorPhoto($them);
    $me = vendorPortal($this->vendor);

    $me->getJson(ASKED)->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.status_counts.all', 0);
    foreach ([$theirs->id, $theirs->displayNumber()] as $id) {
        $me->getJson(ASKED."/{$id}")->assertNotFound();
        $me->postJson(ASKED."/{$id}/take-back")->assertNotFound();
        $me->postJson(ASKED."/{$id}/send-again", [])->assertNotFound();
    }
    $me->postJson(ASKED."/uploads/{$upload}/complete")->assertNotFound();
    expect(catalogErrors($me->postJson(ASKED, wanted($me, ['photos' => [['kind' => 'front', 'upload_id' => $upload], ['kind' => 'back', 'upload_id' => vendorPhoto($me)]]]))))
        ->toBe(['photos.0' => 'This photo is gone. Upload it again.'])
        ->and(catalogErrors($me->postJson(ASKED, wanted($me, ['location_ids' => $theirs->location_ids]))))->toHaveKey('location_ids');
    $me->getJson('/vendor/v1/catalog/product-check?search=secret%20pickle')->assertOk()->assertJsonPath('data.waiting_request', null);
    expect($theirs->refresh()->status->value)->toBe('waiting');
});

it('sends a request to the queue of our staff, once', function (): void {
    milk('Farm milk')->brand->update(['name' => 'Hill Farm']);
    $me = vendorPortal($this->vendor);
    $body = wanted($me);

    $sent = $me->postJson(ASKED, $body)->assertCreated()
        ->assertJsonPath('data.status', 'waiting')->assertJsonPath('data.name', 'Farm milk')->assertJsonPath('data.brand_name', 'Hill Farm')
        ->assertJsonPath('data.category.path', ['All Milk', 'Milk'])->assertJsonPath('data.sizes.0.label', '500 ml')->assertJsonPath('data.sizes.0.became', null)
        ->assertJsonPath('data.attributes.0', ['name' => 'Food type', 'display' => 'Veg'])->assertJsonPath('data.can_send_again', false)
        ->assertJsonCount(2, 'data.photos')->json('data');
    $me->postJson(ASKED, $body)->assertOk()->assertJsonPath('data.id', $sent['id']);
    expect(VendorProductRequest::query()->count())->toBe(1)
        ->and(VendorProductRequest::query()->sole()->match)->toBe(CatalogMatch::Similar)
        ->and(RequestPhotoUpload::query()->count())->toBe(0)
        ->and(AuditEntry::query()->where('action', 'product_request.sent')->count())->toBe(1);
    $this->get($sent['photos'][0]['url'])->assertOk();

    $me->getJson(ASKED)->assertOk()->assertJsonPath('meta.status_counts.waiting', 1)->assertJsonPath('data.0.number', $sent['number'])->assertJsonPath('data.0.sizes', ['500 ml']);
    $me->getJson(LISTINGS)->assertJsonPath('meta.waiting_requests', 1);
    catalogStaff()->getJson(REQUESTS."/{$sent['id']}")->assertOk()->assertJsonPath('data.vendor.id', $this->vendor->id)->assertJsonPath('data.vendor_note', 'Sells well here.');
});

it('shows the listings after an approval, without naming our staff', function (): void {
    $me = vendorPortal($this->vendor);
    $id = $me->postJson(ASKED, wanted($me))->assertCreated()->json('data.id');
    $request = VendorProductRequest::query()->with(['sizes', 'photos'])->findOrFail($id);
    catalogStaff('admin', ['name' => 'Ravi Reviewer'])->postJson(REQUESTS."/{$id}/approve", approveBody($request, ['name' => 'Farm fresh milk']))->assertOk();

    $response = vendorPortal($this->vendor)->getJson(ASKED."/{$request->displayNumber()}")->assertOk()
        ->assertJsonPath('data.status', 'approved')->assertJsonPath('data.decision', 'new_product')->assertJsonPath('data.product.name', 'Farm fresh milk')
        ->assertJsonPath('data.name', 'Farm milk')->assertJsonPath('data.sizes.0.became.new', true)
        ->assertJsonCount(1, 'data.listings')->assertJsonPath('data.listings.0.status', 'to_finish')->assertJsonPath('data.listings.0.location_id', $this->shop->id);
    expect($response->getContent())->not->toContain('Ravi Reviewer')
        ->and(VendorListing::query()->sole()->added_by_name)->toBe('Kavya Shetty')
        ->and(listingEvents()[0]['change'])->toBe('added');
});

it('says what is wrong with the form', function (): void {
    $me = vendorPortal($this->vendor);
    $photos = wanted($me)['photos'];
    $send = fn (array $changes): array => catalogErrors($me->postJson(ASKED, wanted($me, ['photos' => $photos, ...$changes])));

    expect(array_keys(catalogErrors($me->postJson(ASKED, []))))->toEqualCanonicalizing(['name', 'brand_name', 'category_id', 'sold_as', 'sizes', 'photos'])
        ->and($send(['name' => 'Ra']))->toHaveKey('name')
        ->and($send(['unbranded' => true]))->toHaveKey('brand_name')
        ->and($send(['category_id' => shelf()->parent_id]))->toBe(['category_id' => 'Pick a category from the list.'])
        ->and($send(['food_type' => null, 'shelf_life' => null, 'storage' => null, 'country_of_origin' => null]))->toHaveKeys(['food_type', 'shelf_life', 'storage', 'country_of_origin'])
        ->and($send(['food_type' => 'nope', 'shelf_life' => 5000]))->toHaveKeys(['food_type', 'shelf_life'])
        ->and($send(['label' => ['fssai' => '123']]))->toHaveKey('label.fssai')
        ->and($send(['sizes' => [['size' => 0.5, 'unit' => 'l', 'mrp_paise' => 3000], ['size' => 500, 'unit' => 'ml', 'mrp_paise' => 3000]]]))->toBe(['sizes.1.size' => 'Same as 0.5 l.'])
        ->and($send(['sizes' => [['size' => 500, 'unit' => 'ml', 'mrp_paise' => 0, 'barcode' => '8901262010017']]]))->toHaveKeys(['sizes.0.mrp_paise', 'sizes.0.barcode'])
        ->and($send(['photos' => [$photos[0]]]))->toBe(['photos' => 'Add a photo of the back, with the label.'])
        ->and($send(['photos' => [$photos[1]]]))->toBe(['photos' => 'Add a photo of the front.'])
        ->and($send(['photos' => [$photos[0], $photos[0]]]))->toHaveKey('photos.0.upload_id')
        ->and($send(['location_ids' => []]))->toHaveKey('location_ids')
        ->and(VendorProductRequest::query()->count())->toBe(0);
});

it('has its own rules for loose items, other goods and medicines', function (): void {
    $me = vendorPortal($this->vendor);
    $loose = ['sold_as' => 'loose', 'label' => null, 'sizes' => [['size' => 1, 'unit' => 'kg', 'mrp_paise' => 6000]]];
    expect(catalogErrors($me->postJson(ASKED, wanted($me, ['sold_as' => 'loose']))))->toHaveKeys(['label', 'sizes.0.barcode', 'photos']);
    $me->postJson(ASKED, wanted($me, [...$loose, 'photos' => [['kind' => 'front', 'upload_id' => vendorPhoto($me)]]]))->assertCreated();

    $soap = ['category_id' => shelf('Soap', 'grocery', false)->id, 'name' => 'Soap', 'sizes' => [['size' => 1, 'unit' => 'piece', 'mrp_paise' => 6000]]];
    expect(catalogErrors($me->postJson(ASKED, wanted($me, $soap))))->toHaveKeys(['food_type', 'shelf_life']);
    $me->postJson(ASKED, wanted($me, [...$soap, 'food_type' => null, 'shelf_life' => null]))->assertCreated();

    $drops = [...$soap, 'category_id' => shelf('Cough', 'basic_medicines', false)->id, 'name' => 'Cough drops', 'food_type' => null, 'shelf_life' => null];
    $me->postJson(ASKED, wanted($me, $drops))->assertForbidden()->assertJsonPath('code', 'VENDOR_GROUP_NOT_ALLOWED');
    $this->vendor->update(['sells' => [ProductGroup::BasicMedicines], 'drug_licence_number' => 'KA-1', 'drug_licence_valid_until' => now()->addYear()]);
    expect(catalogErrors($me->postJson(ASKED, wanted($me, $drops))))->toHaveKey('no_prescription_needed');
    $me->postJson(ASKED, wanted($me, [...$drops, 'no_prescription_needed' => true]))->assertCreated();
});

it('refuses a barcode that is on sale or asked for already', function (): void {
    $known = milk('Known milk');
    $known->variants[0]->update(['barcode' => '08901262010016']);
    $me = vendorPortal($this->vendor);
    $body = wanted($me);

    $refused = $me->postJson(ASKED, $body);
    expect(catalogErrors($refused))->toBe(['sizes.0.barcode' => 'We already have this barcode: Known milk.'])
        ->and($refused->json('duplicates.0.product_id'))->toBe($known->id);
    // Our staff decide about hidden products; the vendor only hears that we don't sell it.
    $known->update(['status' => 'hidden']);
    $number = $me->postJson(ASKED, $body)->assertCreated()->json('data.number');
    expect(catalogErrors($me->postJson(ASKED, wanted($me))))->toBe(['sizes.0.barcode' => "You already asked for it in {$number}."]);
});

it('keeps the number of waiting requests low', function (): void {
    config(['catalog.vendors.max_waiting_requests' => 1]);
    vendorRequest(vendor: $this->vendor);
    $me = vendorPortal($this->vendor);
    $me->postJson(ASKED, wanted($me))->assertConflict()->assertJsonPath('code', 'PRODUCT_REQUEST_LIMIT_REACHED');
});

it('needs no location when the stock is in our dark store', function (): void {
    $this->vendor->update(['delivery_mode' => DeliveryMode::DarkStoreStock]);
    $me = vendorPortal($this->vendor);
    expect(catalogErrors($me->postJson(ASKED, wanted($me))))->toHaveKey('location_ids');
    $me->postJson(ASKED, wanted($me, ['location_ids' => []]))->assertCreated()->assertJsonPath('data.location_ids', []);
});

it('takes a request back only while it waits', function (): void {
    $sent = vendorRequest(vendor: $this->vendor);
    $me = vendorPortal($this->vendor);
    $path = ASKED."/{$sent->id}/take-back";

    $me->postJson($path)->assertOk()->assertJsonPath('data.status', 'withdrawn')->assertJsonPath('data.withdrawn_by', 'Kavya Shetty')->assertJsonPath('data.can_send_again', true);
    $me->postJson($path)->assertOk();
    expect(AuditEntry::query()->where('action', 'product_request.withdrawn')->count())->toBe(1);
    $staff = catalogStaff('admin', ['name' => 'Ravi Reviewer']);
    $staff->postJson(REQUESTS."/{$sent->id}/reject", ['reason' => 'details_wrong'])->assertConflict()->assertJsonPath('code', 'PRODUCT_REQUEST_WITHDRAWN');
    $staff->getJson(REQUESTS."/{$sent->id}")->assertOk()->assertJsonPath('data.withdrawn_by', 'Kavya Shetty');

    $decided = vendorRequest(['name' => 'Other milk'], vendor: $this->vendor);
    $staff->postJson(REQUESTS."/{$decided->id}/reject", ['reason' => 'not_allowed_to_sell'])->assertOk();
    $late = vendorPortal($this->vendor)->postJson(ASKED."/{$decided->id}/take-back")->assertConflict()->assertJsonPath('code', 'PRODUCT_REQUEST_ALREADY_DECIDED');
    expect($late->getContent())->not->toContain('Ravi');
});

it('sends a rejected request again with old and new photos', function (): void {
    $old = vendorRequest(['name' => 'Farm milk'], photos: [pictureFile(), pictureFile(900, 900)], vendor: $this->vendor);
    $body = fn (TestCase $me): array => wanted($me, ['photos' => [['kind' => 'front', 'photo_id' => $old->photos[0]->id], ['kind' => 'back', 'upload_id' => vendorPhoto($me)]]]);
    $path = ASKED."/{$old->id}/send-again";
    $me = vendorPortal($this->vendor);
    $me->postJson($path, $body($me))->assertConflict()->assertJsonPath('code', 'PRODUCT_REQUEST_CANT_SEND_AGAIN');

    catalogStaff()->postJson(REQUESTS."/{$old->id}/reject", ['reason' => 'photos_not_usable', 'message' => 'Blurred.'])->assertOk();
    $me = vendorPortal($this->vendor);
    $me->getJson(ASKED."/{$old->id}")->assertJsonPath('data.message', 'Blurred.')->assertJsonPath('data.can_send_again', true);
    $form = $body($me);
    $new = $me->postJson($path, $form)->assertCreated()->assertJsonPath('data.previous.id', $old->id)->assertJsonCount(2, 'data.photos')->json('data');
    $me->postJson($path, $form)->assertOk()->assertJsonPath('data.id', $new['id']);
    $me->postJson($path, $body($me))->assertConflict()->assertJsonPath('code', 'PRODUCT_REQUEST_ALREADY_SENT_AGAIN')->assertJsonPath('next.number', $new['number']);
    $me->getJson(ASKED."/{$old->id}")->assertJsonPath('data.next.id', $new['id'])->assertJsonPath('data.can_send_again', false);
    expect(VendorProductRequest::query()->findOrFail($new['id'])->photos[0]->storage_key)->toBe($old->photos[0]->storage_key);

    // Not with a photo of another request, and not after a final no.
    $final = vendorRequest(['name' => 'Pickle'], vendor: $this->vendor);
    $form = wanted($me, ['photos' => [['kind' => 'front', 'photo_id' => $old->photos[0]->id], ['kind' => 'back', 'upload_id' => vendorPhoto($me)]], 'sizes' => [['size' => 1, 'unit' => 'l', 'mrp_paise' => 100]]]);
    catalogStaff()->postJson(REQUESTS."/{$final->id}/reject", ['reason' => 'outside_categories'])->assertOk();
    $me = vendorPortal($this->vendor);
    $me->postJson(ASKED."/{$final->id}/send-again", $form)->assertConflict()->assertJsonPath('code', 'PRODUCT_REQUEST_CANT_SEND_AGAIN');
    $final->update(['reject_reason' => 'other']);
    expect(catalogErrors($me->postJson(ASKED."/{$final->id}/send-again", $form)))->toHaveKey('photos.0');
});

it('checks what is inside a photo', function (): void {
    $me = vendorPortal($this->vendor);
    $start = fn (): array => $me->postJson(ASKED.'/uploads', ['file_name' => 'C:\\photos\\front.jpg', 'content_type' => 'image/jpeg', 'size_bytes' => 1000])->assertCreated()->json('data');

    $link = $start();
    $finish = ASKED."/uploads/{$link['id']}/complete";
    $me->postJson($finish)->assertConflict()->assertJsonPath('code', 'IMAGE_NOT_UPLOADED');
    $this->call('PUT', $link['url'], content: pictureFile());
    $me->postJson($finish)->assertOk()->assertJsonPath('data.file_name', 'front.jpg')->assertJsonPath('data.width', 1000);
    // The link still works, but the checked photo is somewhere else.
    $this->call('PUT', $link['url'], content: 'evil');
    $url = $me->postJson($finish)->assertOk()->json('data.url');
    expect($this->get($url)->streamedContent())->toBe(pictureFile());

    foreach ([['<?php evil();', 'IMAGE_TYPE_NOT_ALLOWED'], [pictureFile(500, 900), 'IMAGE_TOO_SMALL']] as [$contents, $code]) {
        $link = $start();
        $this->call('PUT', $link['url'], content: $contents);
        $me->postJson(ASKED."/uploads/{$link['id']}/complete")->assertStatus(400)->assertJsonPath('code', $code);
        $me->postJson(ASKED."/uploads/{$link['id']}/complete")->assertNotFound();
    }
    expect(catalogErrors($me->postJson(ASKED.'/uploads', ['file_name' => 'a.gif', 'content_type' => 'image/gif', 'size_bytes' => 11_000_000])))->toHaveKeys(['content_type', 'size_bytes']);
});

it('limits photo uploads per hour', function (): void {
    config(['api.rate_limits.vendor_request_photos_per_hour' => 1]);
    $me = vendorPortal($this->vendor);
    vendorPhoto($me);
    $me->postJson(ASKED.'/uploads', ['file_name' => 'a.jpg', 'content_type' => 'image/jpeg', 'size_bytes' => 1])->assertTooManyRequests();
});

it('deletes photos nobody sent, and keeps the others', function (): void {
    $me = vendorPortal($this->vendor);
    $me->postJson(ASKED, wanted($me))->assertCreated();
    vendorPhoto($me);
    expect(pictureFiles('catalog/requests'))->toHaveCount(3);

    $this->travel(6)->days();
    $this->artisan('catalog:clean-up-media')->assertSuccessful();
    expect(pictureFiles('catalog/requests'))->toHaveCount(3);
    $this->travel(2)->days();
    $this->artisan('catalog:clean-up-media')->assertSuccessful();
    expect(pictureFiles('catalog/requests'))->toHaveCount(2)->and(RequestPhotoUpload::query()->count())->toBe(0);
});

it('checks if we have a product before the form', function (): void {
    $known = milk('Toned milk');
    $known->variants[0]->update(['barcode' => '8901262010016']);
    $known->brand->update(['name' => 'Amul']);
    $frozen = milk('Peas', ['category_id' => shelf('Peas', 'frozen')->id]);
    $frozen->variants[0]->update(['barcode' => '8901000000316']);
    vendorRequest(['name' => 'Malnad filter coffee'], [['size' => 200, 'unit' => 'g', 'mrp_paise' => 100, 'barcode' => '8901000000323']], vendor: $this->vendor);
    $me = vendorPortal($this->vendor);
    $check = fn (string $search) => $me->getJson('/vendor/v1/catalog/product-check?search='.urlencode($search))->assertOk();

    $check('8901262 010016')->assertJsonPath('data.product.id', $known->id)->assertJsonPath('data.outside_group', null);
    $check('8901000000316')->assertJsonPath('data.product', null)->assertJsonPath('data.outside_group', 'All Peas');
    $check('8901000000323')->assertJsonPath('data.product', null)->assertJsonPath('data.waiting_request.name', 'Malnad filter coffee');
    $check('amul toned milk')->assertJsonPath('data.similar.0.id', $known->id)->assertJsonPath('data.waiting_request', null);
    $check('malnad coffee filter')->assertJsonPath('data.similar', [])->assertJsonPath('data.waiting_request.sizes', ['200 g']);
    $check('peas')->assertJsonPath('data.similar', []);
    expect(catalogErrors($me->getJson('/vendor/v1/catalog/product-check')))->toHaveKey('search');
});

it('lists requests by tab and search, and what the form offers', function (): void {
    $one = vendorRequest(['name' => 'Farm milk'], [['size' => 1, 'unit' => 'l', 'mrp_paise' => 100, 'barcode' => '8901262010016']], vendor: $this->vendor);
    vendorRequest(['name' => 'Honey', 'status' => 'withdrawn', 'sent_at' => now()->subDay()], vendor: $this->vendor);
    $me = vendorPortal($this->vendor);
    $names = fn (string $query): array => array_column($me->getJson(ASKED."?{$query}")->assertOk()->json('data'), 'name');

    expect($names(''))->toBe(['Farm milk', 'Honey'])->and($names('status=withdrawn'))->toBe(['Honey'])->and($names('search=890126'))->toBe(['Farm milk'])
        ->and($names("search={$one->displayNumber()}"))->toBe(['Farm milk'])->and($names('search=hon'))->toBe(['Honey']);
    $me->getJson(ASKED)->assertJsonPath('meta.status_counts', ['waiting' => 1, 'approved' => 0, 'rejected' => 0, 'withdrawn' => 1, 'all' => 2]);

    $me->getJson('/vendor/v1/catalog/request-options')->assertOk()->assertJsonPath('data.food_types.0', ['code' => 'veg', 'label' => 'Veg'])
        ->assertJsonPath('data.countries.0.code', 'in')->assertJsonPath('data.shelf_life_days', ['min' => 1, 'max' => 1825])->assertJsonPath('data.limits.photos', 6);
});

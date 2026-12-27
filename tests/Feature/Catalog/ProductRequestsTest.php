<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\VendorListing;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Notifications\Contracts\SmsSender;
use App\Modules\Partners\Contracts\ProductGroup;
use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use Database\Factories\ProductFactory;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Fakes\FakeSmsSender;

/*
 * KAN-406 (CAT-B3.1): the approval queue under /admin/v1/catalog/product-requests. Vendors send requests with KAN-371;
 * here vendorRequest() saves them.
 */

require_once __DIR__.'/../../Support/catalog.php';
require_once __DIR__.'/../../Support/products.php';
require_once __DIR__.'/../../Support/product-requests.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['filesystems.disks.local.root' => storage_path('framework/testing/media-'.Str::random(8))]);
    Storage::forgetDisk('local');
    $this->app->instance(SmsSender::class, $this->sms = new FakeSmsSender);
});

afterEach(fn () => File::deleteDirectory(config('filesystems.disks.local.root')));

it('needs a signed-in staff member with the permission, and all cities for decisions', function (): void {
    $request = vendorRequest();
    $one = REQUESTS."/{$request->id}";
    $reads = [['GET', REQUESTS], ['GET', $one]];
    $changes = [['POST', "{$one}/approve"], ['POST', "{$one}/merge"], ['POST', "{$one}/reject"]];

    foreach ([...$reads, ...$changes] as [$method, $url]) {
        $this->json($method, $url)->assertUnauthorized();
    }
    $support = catalogStaff('support');
    foreach ([...$reads, ...$changes] as [$method, $url]) {
        $support->json($method, $url)->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
    }
    $city = catalogCityStaff();
    foreach ($reads as [$method, $url]) {
        $city->json($method, $url)->assertOk();
    }
    foreach ($changes as [$method, $url]) {
        $city->json($method, $url)->assertForbidden()->assertJsonPath('detail', 'Only staff with access to all cities can change the catalog.');
    }
});

it('lets someone who only looks at requests open the products to compare, but not decide', function (): void {
    $request = vendorRequest();
    $product = Product::factory()->create();
    $role = Role::query()->create(['code' => 'approvals_test', 'name' => 'Approvals test', 'scope_level' => 'platform', 'is_system' => false]);
    $role->syncPermissions(['catalog.approvals.view']);
    $user = StaffUser::factory()->create(['scope_level' => 'platform']);
    $user->roles()->attach($role->id);
    $staff = catalogSignIn($user);

    $staff->getJson(PRODUCTS)->assertOk();
    $staff->getJson(PRODUCTS."/{$product->id}")->assertOk();
    $staff->postJson(REQUESTS."/{$request->id}/reject", ['reason' => 'details_wrong'])->assertForbidden();
});

it('lists requests with tabs, search and filters', function (): void {
    $amul = Brand::factory()->create(['name' => 'Amul Fresh']);
    $first = vendorRequest(['name' => 'Farm milk', 'brand_name' => 'amul  fresh', 'unbranded' => false, 'sent_at' => now()->subHours(3)], [['size' => 1, 'unit' => 'l', 'mrp_paise' => 100, 'barcode' => '8901234567890']]);
    $second = vendorRequest(['name' => 'Rice', 'brand_name' => 'Nobody knows', 'unbranded' => false, 'category_id' => shelf('Rice', 'grocery')->id, 'sent_at' => now()->subHour(), 'match' => 'similar'], vendor: Vendor::factory()->create(['shop_name' => 'Corner 100% Store']));
    vendorRequest(['name' => 'Old', 'status' => 'withdrawn', 'sent_at' => now()->subHours(2)], photos: []);
    $admin = catalogStaff();
    $names = fn (string $query): array => array_column($admin->getJson(REQUESTS."?{$query}")->assertOk()->json('data'), 'name');

    $admin->getJson(REQUESTS.'?status=waiting')->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('meta.status_counts', ['waiting' => 2, 'approved' => 0, 'rejected' => 0, 'withdrawn' => 1, 'all' => 3])
        ->assertJsonPath('data.0.id', $first->id)
        ->assertJsonPath('data.0.number', $first->displayNumber())
        ->assertJsonPath('data.0.brand', ['id' => $amul->id, 'name' => 'Amul Fresh'])
        ->assertJsonPath('data.0.vendor.name', 'Shetty Fresh')
        ->assertJsonPath('data.0.category.path', ['All Milk', 'Milk'])
        ->assertJsonPath('data.1.brand', null)
        ->assertJsonPath('data.1.match', 'similar');

    expect($names(''))->toBe(['Rice', 'Old', 'Farm milk'])
        ->and($names('status=waiting&direction=desc'))->toBe(['Rice', 'Farm milk'])
        ->and($names('match=similar'))->toBe(['Rice'])
        ->and($names('category_id='.strtoupper((string) shelf('Rice', 'grocery')->parent_id)))->toBe(['Rice'])
        ->and($names('search=RIC'))->toBe(['Rice'])
        ->and($names('search=amul'))->toBe(['Farm milk'])
        ->and($names('search=100%25'))->toBe(['Rice'])
        ->and($names('search=89012'))->toBe(['Farm milk'])
        ->and($names('search='.strtolower($second->displayNumber())))->toBe(['Rice']);
    $admin->getJson(REQUESTS.'?status=new')->assertStatus(400);
});

it('shows a request with everything the form needs', function (): void {
    $before = vendorRequest(['status' => 'rejected', 'decision' => 'rejected', 'reject_reason' => 'photos_not_usable', 'message' => 'Too dark'], photos: []);
    $vendor = Vendor::query()->findOrFail($before->vendor_id);
    $request = vendorRequest(['previous_request_id' => $before->id, 'vendor_note' => 'Sells well'], vendor: $vendor);
    $admin = catalogStaff();

    $data = $admin->getJson(REQUESTS.'/'.strtolower($request->displayNumber()))->assertOk()
        ->assertJsonPath('data.id', $request->id)
        ->assertJsonPath('data.vendor.requests', 2)->assertJsonPath('data.vendor.approved', 0)->assertJsonPath('data.vendor.active', true)
        ->assertJsonPath('data.previous.message', 'Too dark')->assertJsonPath('data.next', null)
        ->assertJsonPath('data.attributes', fn (array $rows): bool => $rows == [
            [...answer('food_type', 'veg'), 'code' => 'food_type', 'name' => 'Food type', 'display' => 'Veg'],
            [...answer('storage', 'chilled'), 'code' => 'storage', 'name' => 'Storage', 'display' => 'Chilled'],
            [...answer('shelf_life', 2), 'code' => 'shelf_life', 'name' => 'Shelf life', 'display' => '2 days'],
            [...answer('country_of_origin', 'in'), 'code' => 'country_of_origin', 'name' => 'Country of origin', 'display' => 'India'],
        ])
        ->assertJsonPath('data.sizes.0.label', '500 ml')->assertJsonPath('data.match', 'none')->assertJsonPath('data.matches', [])->json('data');
    $this->get($data['photos'][0]['url'])->assertOk();

    $admin->getJson(REQUESTS."/{$before->id}")->assertJsonPath('data.next.id', $request->id);
    $admin->getJson(REQUESTS.'/NP-999999999')->assertNotFound();
});

it('finds products that may be the same, best first', function (): void {
    $brand = Brand::factory()->create(['name' => 'Amul']);
    $milk = shelf();
    $sameCode = Product::factory()->draft()->create(['name' => 'Something else']);
    $variant = $sameCode->variants()->firstOrFail();
    $variant->update(['barcode' => '8901234567890']);
    $similar = Product::factory()->create(['name' => 'Amul Taaza Milk', 'brand_id' => $brand->id, 'category_id' => $milk->id]);
    $half = ProductFactory::addPackSize($similar, ['size' => 0.5, 'unit' => 'l']);
    Product::factory()->create(['name' => 'Gold', 'brand_id' => $brand->id, 'category_id' => $milk->id]);
    $nearly = Product::factory()->create(['name' => 'Milk, taaza', 'category_id' => $milk->id]);

    $request = vendorRequest(['name' => 'Taaza milk', 'brand_name' => 'AMUL', 'unbranded' => false], [
        ['size' => 500, 'unit' => 'ml', 'mrp_paise' => 3000], ['size' => 1, 'unit' => 'l', 'mrp_paise' => 5800, 'barcode' => '08901234567890'],
    ]);

    $matches = catalogStaff()->getJson(REQUESTS."/{$request->id}")->assertOk()->assertJsonPath('data.match', 'same_barcode')->json('data.matches');
    expect(array_column($matches, 'product_id'))->toBe([$sameCode->id, $similar->id, $nearly->id])
        ->and(array_column($matches, 'match'))->toBe(['same_barcode', 'similar', 'similar'])
        ->and($matches[0]['sizes'])->toBe([['request_size_id' => $request->sizes[1]->id, 'pack_size_id' => $variant->id, 'same' => 'barcode']])
        ->and($matches[1]['sizes'])->toBe([['request_size_id' => $request->sizes[0]->id, 'pack_size_id' => $half->id, 'same' => 'size']])
        ->and($request->fresh()->match->value)->toBe('same_barcode');
});

it('approves a request once: product, listings, photos, SMS', function (): void {
    $request = vendorRequest(photos: [pictureFile(), pictureFile(1200, 900)]);
    $second = VendorLocation::factory()->create(['vendor_id' => $request->vendor_id]);
    $gone = strtolower((string) Str::ulid());
    $request->update(['location_ids' => [...$request->location_ids, $second->id, $gone]]);
    VendorUser::factory()->packer()->forVendor($request->vendor_id)->create();
    $admin = catalogStaff('admin', ['name' => 'Priya Nair']);
    $body = approveBody($request, ['name' => 'Farm fresh milk']);
    $body['pack_sizes'][] = packSize(['size' => 2, 'unit' => 'l']);

    $data = $admin->postJson(REQUESTS."/{$request->id}/approve", $body)->assertOk()
        ->assertJsonPath('data.status', 'approved')->assertJsonPath('data.decision', 'new_product')->assertJsonPath('data.decided_by', 'Priya Nair')
        ->assertJsonPath('data.name', 'Farm milk')->assertJsonPath('data.product.name', 'Farm fresh milk')
        ->assertJsonPath('data.listings', 4)->assertJsonPath('data.sizes.0.added', true)->json('data');

    // Sent again (double click, lost answer): the same answer, nothing twice.
    $admin->postJson(REQUESTS."/{$request->id}/approve", $body)->assertOk()->assertJsonPath('data.product.id', $data['product']['id']);

    $product = Product::query()->with(['variants', 'images.image'])->sole();
    expect($product->status->value)->toBe('active')
        ->and($product->variants)->toHaveCount(3)
        ->and($product->images)->toHaveCount(2)
        ->and($product->images[0]->image->status->value)->toBe('ready')
        ->and(array_column($data['sizes'], 'pack_size_id'))->toBe($product->variants->take(2)->pluck('id')->all())
        ->and(array_column($data['photos'], 'image_id'))->toBe($product->images->pluck('image_id')->all())
        ->and(VendorListing::query()->where('vendor_id', $request->vendor_id)->count())->toBe(4)
        ->and(VendorListing::query()->where('variant_id', $product->variants[2]->id)->exists())->toBeFalse()
        ->and(VendorListing::query()->where('location_id', $gone)->exists())->toBeFalse()
        ->and(productEvents('created'))->toHaveCount(1)
        ->and(AuditEntry::query()->where('action', 'product_request.approved')->count())->toBe(1)
        ->and($this->sms->sent)->toHaveCount(1)
        ->and($this->sms->sent[0]['message'])->toContain('Farm milk is approved as Farm fresh milk.')
        // The vendor's own files stay with the request.
        ->and(pictureFiles("catalog/requests/{$request->id}"))->toHaveCount(2)
        ->and(pictureFiles('catalog/originals'))->toHaveCount(2);
});

it('tells a second person who decided', function (string $url, Closure $body): void {
    $request = vendorRequest();
    catalogStaff('admin', ['name' => 'Priya Nair'])->postJson(REQUESTS."/{$request->id}/reject", ['reason' => 'details_wrong'])->assertOk();
    $other = catalogStaff('admin', ['name' => 'Ravi Kumar']);

    $other->postJson(REQUESTS."/{$request->id}/{$url}", $body($request))->assertStatus(409)
        ->assertJsonPath('code', 'PRODUCT_REQUEST_ALREADY_DECIDED')->assertJsonPath('decided_by', 'Priya Nair')->assertJsonPath('request_status', 'rejected');
    $request->refresh()->forceFill(['status' => 'withdrawn', 'decision' => null, 'reject_reason' => null, 'decided_by_id' => null])->save();
    $other->postJson(REQUESTS."/{$request->id}/{$url}", $body($request))->assertStatus(409)->assertJsonPath('code', 'PRODUCT_REQUEST_WITHDRAWN');

    expect(Product::query()->where('name', 'Farm milk')->exists())->toBeFalse()->and(VendorListing::query()->exists())->toBeFalse()
        ->and(pictureFiles('catalog/originals'))->toBe([]);
})->with([
    'approve' => ['approve', fn (VendorProductRequest $request): array => approveBody($request)],
    'merge' => ['merge', fn (VendorProductRequest $request): array => mergeBody($request, Product::factory()->create()->id, [])],
    'reject' => ['reject', fn (VendorProductRequest $request): array => ['reason' => 'other', 'message' => 'No']],
]);

it('checks the approve form like a new product and saves nothing', function (): void {
    $request = vendorRequest(sizes: [['size' => 1, 'unit' => 'l', 'mrp_paise' => 5800, 'barcode' => '8901234567890']], photos: [pictureFile(700, 700)]);
    $taken = Product::factory()->create(['name' => 'FARM MILK', 'category_id' => $request->category_id]);
    $taken->variants()->update(['barcode' => '8901234567890']);
    $admin = catalogStaff();
    $approve = fn (array $changes) => $admin->postJson(REQUESTS."/{$request->id}/approve", approveBody($request, $changes));

    $errors = $approve([]);
    expect(catalogErrors($errors))->toHaveKeys(['name', 'pack_sizes.0.barcode', 'images.0.image_id'])
        ->and(array_column($errors->json('duplicates'), 'product_id'))->toBe([$taken->id, $taken->id]);

    $size = $request->sizes[0]->id;
    $image = [['image_id' => Image::factory()->create()->id]];
    expect(catalogErrors($approve(['name' => 'New', 'images' => $image, 'tax_class_id' => null, 'pack_sizes' => [packSize(['request_size_id' => $size])]])))->toHaveKey('tax_class_id')
        ->and(catalogErrors($approve(['pack_sizes' => [packSize()]])))->toHaveKey('pack_sizes')
        ->and(catalogErrors($approve(['pack_sizes' => [packSize(['request_size_id' => $size]), packSize(['size' => 1, 'request_size_id' => $size])]])))->toHaveKey('pack_sizes.1.request_size_id')
        ->and(catalogErrors($approve(['pack_sizes' => [packSize(['request_size_id' => vendorRequest()->sizes[0]->id])]])))->toHaveKey('pack_sizes.0.request_size_id');

    expect($request->fresh()->status->value)->toBe('waiting')->and(Product::query()->count())->toBe(1)
        ->and(pictureFiles('catalog/originals'))->toBe([])->and($this->sms->sent)->toBe([]);
});

it('uses a picture that is in the library already', function (): void {
    $admin = catalogStaff();
    $image = uploadPicture($admin, pictureFile())->json('data.id');
    $files = pictureFiles('catalog/originals');
    $request = vendorRequest();

    $admin->postJson(REQUESTS."/{$request->id}/approve", approveBody($request, ['images' => [['image_id' => $request->photos[0]->id], ['image_id' => $image]]]))
        ->assertStatus(400)->assertJsonPath('errors.0.field', 'images.1.image_id');
    $admin->postJson(REQUESTS."/{$request->id}/approve", approveBody($request))->assertOk()->assertJsonPath('data.photos.0.image_id', $image);

    expect(Image::query()->where('checksum', hash('sha256', pictureFile()))->count())->toBe(1)->and(pictureFiles('catalog/originals'))->toBe($files);
});

it('links a vendor without own locations once per size', function (): void {
    $vendor = Vendor::factory()->create(['delivery_mode' => DeliveryMode::DarkStoreStock]);
    $request = vendorRequest(['location_ids' => []], vendor: $vendor);

    catalogStaff()->postJson(REQUESTS."/{$request->id}/approve", approveBody($request))->assertOk()->assertJsonPath('data.listings', 2);
    expect(VendorListing::query()->whereNull('location_id')->count())->toBe(2);
});

it('does not link a product the vendor may not sell', function (): void {
    $request = vendorRequest(vendor: Vendor::factory()->create(['sells' => [ProductGroup::Grocery], 'shop_name' => 'Rice Shop']));
    $product = Product::factory()->create(['category_id' => $request->category_id]);
    $admin = catalogStaff();

    foreach (['approve' => approveBody($request), 'merge' => mergeBody($request, $product->id, [])] as $action => $body) {
        $admin->postJson(REQUESTS."/{$request->id}/{$action}", $body)->assertStatus(409)
            ->assertJsonPath('code', 'VENDOR_GROUP_NOT_ALLOWED')->assertJsonPath('detail', 'Rice Shop is not registered to sell products of All Milk.');
    }
    expect(Product::query()->count())->toBe(1);
});

it('adds the vendor to an existing product without changing it', function (): void {
    $request = vendorRequest(['name' => 'Taaza']);
    $admin = catalogStaff();
    $product = $admin->postJson(PRODUCTS, activeBody(['pack_sizes' => [packSize(['size' => 500]), packSize(['size' => 1, 'unit' => 'l'])]]))->assertCreated()->json('data');
    $sizes = array_column($product['pack_sizes'], 'id');
    // The vendor sells one of them there already.
    VendorListing::query()->create(['vendor_id' => $request->vendor_id, 'location_id' => $request->location_ids[0], 'variant_id' => $sizes[0]]);
    $body = mergeBody($request, $product['id'], $sizes);

    $admin->postJson(REQUESTS."/{$request->id}/merge", $body)->assertOk()
        ->assertJsonPath('data.decision', 'added_to_existing')->assertJsonPath('data.sizes.1.pack_size_id', $sizes[1])->assertJsonPath('data.sizes.1.added', false);
    $admin->postJson(REQUESTS."/{$request->id}/merge", $body)->assertOk();
    $admin->postJson(REQUESTS."/{$request->id}/merge", mergeBody($request, Product::factory()->create()->id, []))->assertStatus(409);

    expect(VendorListing::query()->count())->toBe(2)
        ->and(Product::query()->findOrFail($product['id'])->version)->toBe($product['version'])
        ->and(productEvents('updated'))->toBe([])->and(Image::query()->count())->toBe(1)
        ->and($this->sms->sent)->toHaveCount(1)->and($this->sms->sent[0]['message'])->toContain('Taaza is approved as Toned milk');
});

it('adds missing sizes and photos to the existing product', function (): void {
    // The links to the images have the time in them.
    $this->freezeSecond();
    $request = vendorRequest(photos: [pictureFile(), pictureFile(1200, 900)]);
    $admin = catalogStaff();
    $product = $admin->postJson(PRODUCTS, activeBody())->assertCreated()->json('data');

    $data = $admin->postJson(REQUESTS."/{$request->id}/merge", mergeBody($request, $product['id'], [$product['pack_sizes'][0]['id'], null], ['add_photos' => true]))
        ->assertOk()->assertJsonPath('data.sizes.1.added', true)->json('data');
    $after = $admin->getJson(PRODUCTS."/{$product['id']}")->json('data');

    expect(array_column($after['pack_sizes'], 'label'))->toBe(['500 ml', '1 l'])
        ->and($after['pack_sizes'][0])->toEqual($product['pack_sizes'][0])
        ->and($after['pack_sizes'][1]['mrp_paise'])->toBe(5800)
        ->and($after['pack_sizes'][1]['id'])->toBe($data['sizes'][1]['pack_size_id'])
        ->and($after['images'])->toHaveCount(3)->and($after['images'][0])->toEqual($product['images'][0])
        ->and($after['images'][1]['image']['id'])->toBe($data['photos'][0]['image_id'])
        ->and($after['attributes'])->toEqual($product['attributes'])->and($after['label'])->toEqual($product['label'])
        ->and(AuditEntry::query()->where('action', 'product.updated')->count())->toBe(1)->and($data['listings'])->toBe(2);
});

it('explains why a merge does not work, in terms of the dialog', function (): void {
    $request = vendorRequest(sizes: [['size' => 500, 'unit' => 'ml', 'mrp_paise' => 3000], ['size' => 0.5, 'unit' => 'l', 'mrp_paise' => 3000, 'barcode' => '8901234567890']]);
    $admin = catalogStaff();
    $product = $admin->postJson(PRODUCTS, activeBody())->assertCreated()->json('data');
    $other = Product::factory()->create();
    $other->variants()->update(['barcode' => '8901234567890', 'status' => 'hidden']);
    $merge = fn (array $body) => $admin->postJson(REQUESTS."/{$request->id}/merge", $body);
    $size = $product['pack_sizes'][0]['id'];

    $errors = $merge(mergeBody($request, $product['id'], [$size]));
    expect(catalogErrors($errors))->toHaveKeys(['sizes.1.size', 'sizes.1.barcode'])->and($errors->json('duplicates.0.field'))->toBe('sizes.1.barcode')
        ->and(catalogErrors($merge(mergeBody($request, $product['id'], [$size, $other->variants()->value('id')]))))->toHaveKey('sizes.1.pack_size_id')
        ->and(catalogErrors($merge(mergeBody($request, $other->id, [$other->variants()->value('id')]))))->toHaveKey('sizes.0.pack_size_id')
        ->and(catalogErrors($merge(mergeBody($request, strtolower((string) Str::ulid()), []))))->toHaveKey('product_id')
        ->and(catalogErrors($merge(['product_id' => $product['id'], 'sizes' => [['request_size_id' => $request->sizes[0]->id, 'pack_size_id' => $size]]])))->toHaveKey('sizes');

    $merge(mergeBody($request, Product::factory()->draft()->create()->id, []))->assertStatus(409)->assertJsonPath('code', 'PRODUCT_NOT_ACTIVE');
    $loose = Product::factory()->create(['sold_as' => 'loose']);
    expect(catalogErrors($merge(mergeBody($request, $loose->id, []))))->toHaveKey('product_id')->and($request->fresh()->status->value)->toBe('waiting');
});

it('rejects with a reason the vendor reads', function (): void {
    $request = vendorRequest();
    $sender = VendorUser::factory()->forVendor($request->vendor_id)->create();
    $request->update(['sent_by_id' => $sender->id]);
    $admin = catalogStaff();
    $reject = fn (array $body) => $admin->postJson(REQUESTS."/{$request->id}/reject", $body);

    expect(catalogErrors($reject([])))->toBe(['reason' => 'Pick a reason.'])
        ->and(catalogErrors($reject(['reason' => 'other', 'message' => ' '])))->toBe(['message' => 'Tell the vendor why.']);

    $reject(['reason' => 'photos_not_usable', 'message' => 'Too dark'])->assertOk()
        ->assertJsonPath('data.status', 'rejected')->assertJsonPath('data.message', 'Too dark')->assertJsonPath('data.product', null);
    $reject(['reason' => 'photos_not_usable'])->assertOk()->assertJsonPath('data.message', 'Too dark');

    expect($this->sms->sent)->toHaveCount(2)
        ->and($this->sms->sent[0]['message'])->toBe('KiranaMart: Farm milk was not added. Reason: Photos not usable. You can correct it and send it again in the vendor portal.')
        ->and(AuditEntry::query()->where('action', 'product_request.rejected')->count())->toBe(1);
});

it('never lets the database hold a half decision or a listing twice', function (Closure $change): void {
    $request = vendorRequest(photos: []);
    expect(fn () => DB::transaction(fn () => $change($request)))->toThrow(QueryException::class);
})->with([
    'approved without product' => [fn (VendorProductRequest $request) => $request->update(['status' => 'approved', 'decision' => 'new_product'])],
    'listing twice' => [function (VendorProductRequest $request): void {
        $row = ['vendor_id' => $request->vendor_id, 'variant_id' => Product::factory()->create()->variants()->value('id')];
        VendorListing::query()->create($row);
        VendorListing::query()->create($row);
    }],
]);

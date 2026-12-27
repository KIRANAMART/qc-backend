<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\ImageUpload;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductImage;
use App\Modules\Catalog\Infrastructure\Jobs\DeleteImageFiles;
use App\Modules\Catalog\Infrastructure\Jobs\ResizeImage;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/*
 * KAN-405 (CAT-B2.2): the media library under /admin/v1/catalog/media. In tests the queue runs at once, so an image is
 * ready right after the upload.
 */

require_once __DIR__.'/../../Support/catalog.php';
require_once __DIR__.'/../../Support/products.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    // A new folder. Storage::fake() would replace the signed links.
    config(['filesystems.disks.local.root' => storage_path('framework/testing/media-'.Str::random(8))]);
    Storage::forgetDisk('local');
});

afterEach(fn () => File::deleteDirectory(config('filesystems.disks.local.root')));

/** Staff for all cities with exactly these permissions. */
function mediaStaff(string ...$permissions): TestCase
{
    $role = Role::query()->create(['code' => 'media_test', 'name' => 'Media test', 'scope_level' => 'platform', 'is_system' => false]);
    $role->syncPermissions($permissions);
    $user = StaffUser::factory()->create(['scope_level' => 'platform']);
    $user->roles()->attach($role->id);

    return catalogSignIn($user);
}

it('takes a picture from the signed link to three shop sizes', function (): void {
    $admin = catalogStaff('admin', ['name' => 'Priya Nair']);
    $id = uploadPicture($admin, pictureFile(1600, 1000), name: 'C:\\Photos\\milk front.jpg')->assertCreated()
        ->assertJsonPath('meta.already_in_library', false)->assertJsonPath('data.file_name', 'milk front.jpg')->json('data.id');
    $image = $admin->getJson(MEDIA."/{$id}")->assertOk()->assertJsonPath('data.status', 'ready')->assertJsonPath('data.created_by', 'Priya Nair')
        ->assertJsonPath('data.width', 1600)->assertJsonPath('data.height', 1000)->assertJsonPath('data.used_by', [])->json('data');

    foreach (['thumb' => 160, 'card' => 480, 'full' => 1200] as $size => $pixels) {
        $info = getimagesizefromstring($this->get($image['sizes'][$size])->assertOk()->streamedContent());
        expect([$info[0], $info[1], $info['mime']])->toBe([$pixels, $pixels, 'image/webp']);
    }
    $this->get($image['original_url'])->assertOk();
    // The upload itself is gone; one original and three sizes are left.
    expect(pictureFiles('catalog/incoming'))->toBe([])->and(pictureFiles('catalog/originals'))->toHaveCount(1)->and(pictureFiles('catalog/images'))->toHaveCount(3)
        ->and(AuditEntry::query()->where('action', 'image.created')->sole()->subject_id)->toBe($id);
});

it('resizes in a queued job, not in the request', function (): void {
    Queue::fake();
    $admin = catalogStaff();

    $id = uploadPicture($admin)->assertCreated()->assertJsonPath('data.status', 'processing')->assertJsonPath('data.sizes', null)->json('data.id');

    Queue::assertPushedOn('media', ResizeImage::class, fn (ResizeImage $job): bool => $job->imageId === $id && $job->revision === 1);
    expect(pictureFiles('catalog/images'))->toBe([]);
    app()->call([new ResizeImage($id, 1), 'handle']);
    // A second run of the same job changes nothing.
    app()->call([new ResizeImage($id, 1), 'handle']);
    $admin->getJson(MEDIA."/{$id}")->assertJsonPath('data.status', 'ready');
    expect(pictureFiles('catalog/images'))->toHaveCount(3);
});

it('refuses what is not a usable picture and deletes the file', function (Closure $contents, string $usedFor, string $code): void {
    uploadPicture(catalogStaff(), $contents(), $usedFor)->assertStatus(400)->assertJsonPath('code', $code);

    expect(pictureFiles())->toBe([])->and(Image::query()->count())->toBe(0)->and(ImageUpload::query()->count())->toBe(0);
})->with([
    'a PDF called .jpg' => [fn () => '%PDF-1.4 nothing', 'product', 'IMAGE_TYPE_NOT_ALLOWED'],
    'a GIF' => [fn () => pictureFile(type: 'gif'), 'product', 'IMAGE_TYPE_NOT_ALLOWED'],
    'a script' => [fn () => '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'product', 'IMAGE_TYPE_NOT_ALLOWED'],
    'too small for a product' => [fn () => pictureFile(1000, 799), 'product', 'IMAGE_TOO_SMALL'],
    'too small for a category' => [fn () => pictureFile(511, 600), 'category', 'IMAGE_TOO_SMALL'],
    'more than 10 MB' => [fn () => str_repeat('x', 10 * 1024 * 1024 + 1), 'product', 'IMAGE_TOO_LARGE'],
    'a small file with far too many pixels' => [fn () => "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.pack('NN', 30000, 30000)."\x08\x02\0\0\0".pack('N', 0), 'product', 'IMAGE_TOO_MANY_PIXELS'],
]);

it('marks a broken picture as failed, and lets staff replace it', function (): void {
    $admin = catalogStaff();
    // Right header, but nothing behind it.
    $broken = "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.pack('NN', 1000, 1000)."\x08\x02\0\0\0".pack('N', 0);
    $id = uploadPicture($admin, $broken)->assertCreated()->json('data.id');

    $admin->getJson(MEDIA."/{$id}")->assertJsonPath('data.status', 'failed')->assertJsonPath('data.sizes', null);
    $admin->getJson(MEDIA.'?show=failed')->assertJsonPath('data.0.id', $id);
    $admin->postJson(MEDIA."/{$id}/crop", ['crop' => null, 'version' => 1])->assertConflict()->assertJsonPath('code', 'IMAGE_UNREADABLE');
    $admin->postJson(MEDIA."/{$id}/replace", ['upload_id' => sendPicture($admin, pictureFile()), 'version' => 1])->assertOk();
    $admin->getJson(MEDIA."/{$id}")->assertJsonPath('data.status', 'ready')->assertJsonPath('data.version', 2);
});

it('checks the upload request', function (): void {
    $admin = catalogStaff();
    $errors = catalogErrors($admin->postJson(MEDIA.'/uploads', ['file_name' => '', 'content_type' => 'image/gif', 'size_bytes' => 10 * 1024 * 1024 + 1, 'used_for' => 'banner']));

    expect($errors)->toBe([
        'used_for' => 'Say if it is for a product, category or brand.', 'size_bytes' => 'The file is larger than 10 MB.',
        'content_type' => 'Not a picture we can use. Use JPG, PNG or WebP.', 'file_name' => 'Give the file a shorter name.',
    ]);
});

it('waits for the file, and only for the one who asked for the link', function (): void {
    $admin = catalogStaff();
    $link = $admin->postJson(MEDIA.'/uploads', ['file_name' => 'a.jpg', 'content_type' => 'image/jpeg', 'size_bytes' => 10, 'used_for' => 'product'])->json('data');
    $complete = MEDIA."/uploads/{$link['id']}/complete";

    $admin->postJson($complete)->assertConflict()->assertJsonPath('code', 'IMAGE_NOT_UPLOADED');
    $this->call('PUT', $link['url'], content: pictureFile())->assertSuccessful();
    catalogStaff()->postJson($complete)->assertNotFound();
    $this->travel(6)->minutes();
    $this->call('PUT', $link['url'], content: 'late')->assertForbidden();
});

it('notices the same file and offers the image that is there', function (): void {
    $admin = catalogStaff();
    $first = uploadPicture($admin)->assertCreated()->json('data.id');

    uploadPicture($admin, name: 'copy.jpg')->assertOk()->assertJsonPath('data.id', $first)->assertJsonPath('meta.already_in_library', true)->assertJsonPath('data.file_name', 'milk.jpg');
    expect(Image::query()->count())->toBe(1)->and(pictureFiles('catalog/originals'))->toHaveCount(1)->and(pictureFiles('catalog/incoming'))->toBe([]);
});

it('crops from the original, under a new address, and tells the products', function (): void {
    $admin = catalogStaff();
    $image = $admin->getJson(MEDIA.'/'.uploadPicture($admin, pictureFile(2000, 1000))->json('data.id'))->json('data');
    $product = Product::factory()->create();
    ProductImage::query()->create(['product_id' => $product->id, 'image_id' => $image['id'], 'position' => 1]);
    $path = MEDIA."/{$image['id']}";
    $crop = ['x' => 1000, 'y' => 0, 'size' => 1000, 'rotate' => 0];

    $admin->postJson("{$path}/crop", ['crop' => $crop, 'version' => 1])->assertOk();
    $cropped = $admin->getJson($path)->assertJsonPath('data.crop', fn ($saved): bool => $saved == $crop)->assertJsonPath('data.version', 2)->json('data');
    $picture = imagecreatefromstring($this->get($cropped['sizes']['card'])->streamedContent());

    // Only the blue right half is left.
    $corner = imagecolorsforindex($picture, imagecolorat($picture, 5, 5));
    expect($corner['blue'])->toBeGreaterThan(200)->and($corner['red'])->toBeLessThan(60)
        ->and($cropped['sizes']['card'])->not->toBe($image['sizes']['card'])
        ->and(productEvents('updated'))->toHaveCount(1)
        ->and(productEvents('updated')[0])->toMatchArray(['product_id' => $product->id, 'version' => 1, 'changed' => ['images']]);

    expect(catalogErrors($admin->postJson("{$path}/crop", ['crop' => [...$crop, 'x' => 1001], 'version' => 2])))->toBe(['crop' => 'The crop is outside the picture.'])
        ->and(catalogErrors($admin->postJson("{$path}/crop", ['crop' => [...$crop, 'size' => 799], 'version' => 2])))->toBe(['crop' => 'Keep at least 800 x 800 px.'])
        ->and(catalogErrors($admin->postJson("{$path}/crop", ['crop' => [...$crop, 'rotate' => 45], 'version' => 2])))->toHaveKey('crop.rotate');
    $admin->postJson("{$path}/crop", ['crop' => null, 'version' => 1])->assertConflict()->assertJsonPath('code', 'IMAGE_VERSION_CONFLICT');
});

it('keeps the old sizes for a day after a new crop', function (): void {
    $admin = catalogStaff();
    $id = uploadPicture($admin, pictureFile(2000, 1000))->json('data.id');
    Queue::fake();
    $admin->postJson(MEDIA."/{$id}/crop", ['crop' => ['x' => 0, 'y' => 0, 'size' => 900, 'rotate' => 90], 'version' => 1])->assertOk()
        ->assertJsonPath('data.status', 'processing')->assertJsonPath('data.sizes.card', fn (string $url): bool => str_contains($url, "/{$id}/1/card.webp"));

    // The job of the old revision comes late and does nothing.
    app()->call([new ResizeImage($id, 1), 'handle']);
    $admin->getJson(MEDIA."/{$id}")->assertJsonPath('data.status', 'processing');
    app()->call([new ResizeImage($id, 2), 'handle']);

    $admin->getJson(MEDIA."/{$id}")->assertJsonPath('data.sizes.card', fn (string $url): bool => str_contains($url, "/{$id}/2/card.webp"));
    Queue::assertPushed(DeleteImageFiles::class, fn (DeleteImageFiles $job): bool => $job->keys[0] === "catalog/images/{$id}/1/thumb.webp" && $job->delay !== null);
    expect(pictureFiles('catalog/images'))->toHaveCount(6);
});

it('replaces a picture everywhere, but only with one that is big enough there', function (): void {
    $admin = catalogStaff();
    $id = uploadPicture($admin)->json('data.id');
    $admin->patchJson(MEDIA."/{$id}", ['alt_text' => '  Milk   pouch ', 'version' => 1])->assertOk()->assertJsonPath('data.alt_text', 'Milk pouch');
    ProductImage::query()->create(['product_id' => Product::factory()->create()->id, 'image_id' => $id, 'position' => 1]);

    $admin->postJson(MEDIA."/{$id}/replace", ['upload_id' => sendPicture($admin, pictureFile(600, 600), 'category'), 'version' => 2])
        ->assertStatus(400)->assertJsonPath('code', 'IMAGE_TOO_SMALL')->assertJsonPath('min_pixels', 800);
    $upload = sendPicture($admin, pictureFile(900, 900), name: 'new.jpg');
    $admin->postJson(MEDIA."/{$id}/replace", ['upload_id' => $upload, 'version' => 1])->assertConflict();
    $admin->postJson(MEDIA."/{$id}/replace", ['upload_id' => $upload, 'version' => 2])->assertOk()
        ->assertJsonPath('data.file_name', 'new.jpg')->assertJsonPath('data.alt_text', 'Milk pouch')->assertJsonPath('data.width', 900);
    expect(pictureFiles('catalog/originals'))->toHaveCount(1)->and(pictureFiles('catalog/incoming'))->toBe([]);

    expect(catalogErrors($admin->patchJson(MEDIA."/{$id}", ['alt_text' => null, 'version' => 3])))->toBe(['alt_text' => 'Say in a few words what the picture shows.']);
});

it('deletes only an unused image, with its files', function (): void {
    $admin = catalogStaff();
    $id = uploadPicture($admin)->json('data.id');
    $product = Product::factory()->create(['name' => 'Toned milk']);
    $link = ProductImage::query()->create(['product_id' => $product->id, 'image_id' => $id, 'position' => 1]);

    $admin->deleteJson(MEDIA."/{$id}")->assertConflict()->assertJsonPath('code', 'IMAGE_IN_USE')
        ->assertJsonPath('used_by.0', ['type' => 'product', 'id' => $product->id, 'name' => 'Toned milk', 'number' => $product->displayNumber(), 'position' => 1, 'pack_size' => null]);
    $link->delete();
    $admin->deleteJson(MEDIA."/{$id}")->assertNoContent();
    $admin->getJson(MEDIA."/{$id}")->assertNotFound();
    expect(pictureFiles())->toBe([]);
});

it('lists, searches and filters the library, newest first', function (): void {
    $product = Product::factory()->create(['name' => 'Toned milk']);
    $front = Image::factory()->create(['file_name' => 'front.jpg', 'alt_text' => 'Blue pouch', 'created_at' => now()->subDays(3)]);
    ProductImage::query()->create(['product_id' => $product->id, 'image_id' => $front->id, 'position' => 1]);
    $logo = Image::factory()->create(['file_name' => 'logo.png', 'alt_text' => 'Logo', 'created_at' => now()->subDays(2)]);
    Brand::factory()->create(['image_id' => $logo->id]);
    Image::factory()->create(['file_name' => 'old.jpg', 'created_at' => now()->subDay()]);
    $admin = catalogStaff();
    $names = fn (string $query): array => $admin->getJson(MEDIA.'?'.$query)->assertOk()->json('data.*.file_name');

    expect($names(''))->toBe(['old.jpg', 'logo.png', 'front.jpg'])
        ->and($names('show=in_use'))->toBe(['logo.png', 'front.jpg'])
        ->and($names('show=unused'))->toBe(['old.jpg'])
        ->and($names('show=no_alt_text'))->toBe(['old.jpg'])
        ->and($names('search=pouch'))->toBe(['front.jpg'])
        ->and($names('search=toned'))->toBe(['front.jpg'])
        ->and($names('search='.$product->variants[0]->sku))->toBe(['front.jpg'])
        ->and($names('search=LOGO.'))->toBe(['logo.png'])
        ->and($admin->getJson(MEDIA)->json('data.*.uses'))->toBe([0, 1, 1]);
});

it('uses the CDN address when there is one', function (): void {
    config(['catalog.media.public_url' => 'https://img.example.test/']);
    $image = Image::factory()->create();

    catalogStaff()->getJson(MEDIA."/{$image->id}")->assertJsonPath('data.sizes.full', "https://img.example.test/catalog/images/{$image->id}/1/full.webp");
});

it('lets the editors of products, categories and brands upload and look, but not manage the library', function (string $permission, int $crop): void {
    $staff = mediaStaff($permission);
    $id = uploadPicture($staff, pictureFile(1000, 1000))->assertCreated()->json('data.id');

    $staff->getJson(MEDIA)->assertOk();
    $staff->getJson(MEDIA."/{$id}")->assertOk();
    $staff->postJson(MEDIA."/{$id}/crop", ['crop' => null, 'version' => 1])->assertStatus($crop);
    $staff->patchJson(MEDIA."/{$id}", ['alt_text' => 'x', 'version' => 1])->assertForbidden();
    $staff->postJson(MEDIA."/{$id}/replace")->assertForbidden();
    $staff->deleteJson(MEDIA."/{$id}")->assertForbidden();
})->with([['catalog.products.create', 200], ['catalog.products.edit', 200], ['catalog.brands.edit', 403], ['catalog.categories.create', 403]]);

it('is closed for everybody else', function (): void {
    $image = Image::factory()->create();
    $one = MEDIA."/{$image->id}";
    $reads = [['GET', MEDIA], ['GET', $one]];
    $changes = [['POST', MEDIA.'/uploads'], ['POST', MEDIA."/uploads/{$image->id}/complete"], ['PATCH', $one], ['POST', "{$one}/crop"], ['POST', "{$one}/replace"], ['DELETE', $one]];

    foreach ([...$reads, ...$changes] as [$method, $url]) {
        $this->json($method, $url)->assertUnauthorized();
    }
    $viewer = mediaStaff('catalog.products.view');
    foreach ([...$reads, ...$changes] as [$method, $url]) {
        $viewer->json($method, $url)->assertForbidden();
    }
    $city = catalogCityStaff();
    foreach ($reads as [$method, $url]) {
        $city->json($method, $url)->assertOk();
    }
    foreach ($changes as [$method, $url]) {
        $city->json($method, $url)->assertForbidden();
    }
});

it('gives categories and brands a picture, and customers see the one of the category', function (): void {
    $admin = catalogStaff();
    $image = Image::factory()->create(['width' => 512, 'height' => 512]);
    $category = Category::factory()->create(['name' => 'Dairy']);
    $brand = Brand::factory()->create();
    $categoryBody = ['name' => 'Dairy', 'parent_id' => null, 'product_group' => 'grocery', 'status' => 'active'];
    $brandBody = ['name' => 'Amul', 'price_rule' => 'up_to_mrp', 'registered' => false, 'status' => 'active'];
    $shop = fn () => $this->getJson('/customer/v1/catalog/categories')->assertOk();

    $shop()->assertJsonPath('data.0.image', null);
    $admin->patchJson("/admin/v1/catalog/categories/{$category->id}", [...$categoryBody, 'image_id' => $image->id, 'version' => 1])->assertOk()->assertJsonPath('data.image.id', $image->id);
    $admin->patchJson("/admin/v1/catalog/brands/{$brand->id}", [...$brandBody, 'image_id' => $image->id, 'version' => 1])->assertOk()->assertJsonPath('data.image.id', $image->id);
    $shop()->assertJsonPath('data.0.image.alt_text', 'Dairy')->assertJsonPath('data.0.image.sizes.card', fn (string $url): bool => str_contains($url, "/{$image->id}/1/card.webp"));
    $admin->patchJson(MEDIA."/{$image->id}", ['alt_text' => 'Milk and curd', 'version' => 1])->assertOk();
    $shop()->assertJsonPath('data.0.image.alt_text', 'Milk and curd');

    // Not sent = keep it. null = take it away.
    $admin->patchJson("/admin/v1/catalog/categories/{$category->id}", [...$categoryBody, 'name' => 'Dairy 2', 'version' => 2])->assertOk()->assertJsonPath('data.image.id', $image->id);
    $admin->patchJson("/admin/v1/catalog/brands/{$brand->id}", [...$brandBody, 'name' => 'Amul 2', 'version' => 2])->assertOk()->assertJsonPath('data.image.id', $image->id);
    $admin->patchJson("/admin/v1/catalog/categories/{$category->id}", [...$categoryBody, 'image_id' => null, 'version' => 3])->assertOk()->assertJsonPath('data.image', null);
    $shop()->assertJsonPath('data.0.image', null);

    $small = Image::factory()->create(['file_name' => 's.jpg', 'width' => 511]);
    expect(catalogErrors($admin->postJson('/admin/v1/catalog/brands', [...$brandBody, 'name' => 'New', 'image_id' => $small->id])))->toBe(['image_id' => 's.jpg is too small. Use at least 512 x 512 px.']);
});

it('cleans up uploads nobody finished and restarts lost jobs', function (): void {
    $admin = catalogStaff();
    sendPicture($admin, pictureFile());
    $lost = Image::factory()->processing()->create();
    $this->travel(2)->hours();
    Image::factory()->processing()->create();
    Queue::fake();

    $this->artisan('catalog:clean-up-media')->assertSuccessful();
    Queue::assertPushed(ResizeImage::class, 1);
    Queue::assertPushed(ResizeImage::class, fn (ResizeImage $job): bool => $job->imageId === $lost->id);
    expect(ImageUpload::query()->count())->toBe(1);

    $this->travel(1)->days();
    $this->artisan('catalog:clean-up-media')->assertSuccessful();
    expect(ImageUpload::query()->count())->toBe(0)->and(pictureFiles('catalog/incoming'))->toBe([]);
});

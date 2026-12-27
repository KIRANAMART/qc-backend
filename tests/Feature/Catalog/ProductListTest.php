<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductAnswer;
use App\Modules\Catalog\Domain\Models\ProductImage;
use App\Modules\Catalog\Domain\Models\TaxClass;
use Database\Factories\ProductFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/*
 * KAN-404 (CAT-B2.1): the products list, and the numbers of products the catalog masters show.
 */

require_once __DIR__.'/../../Support/catalog.php';
require_once __DIR__.'/../../Support/products.php';

uses(RefreshDatabase::class);

it('lists products with what a row needs', function (): void {
    $milk = shelf();
    $product = Product::factory()->create(['name' => 'Toned milk', 'category_id' => $milk->id, 'brand_id' => Brand::factory()->create(['name' => 'Amul'])->id]);
    ProductFactory::addPackSize($product, ['size' => 200, 'mrp_paise' => 1200]);
    ProductImage::query()->create(['product_id' => $product->id, 'image_id' => ($image = Image::factory()->create())->id, 'position' => 1]);
    Product::factory()->draft()->create(['name' => 'Curd', 'category_id' => $milk->id]);

    $rows = catalogStaff()->getJson(PRODUCTS)->assertOk()->assertJsonPath('meta.total', 2)->json('data');

    expect(array_column($rows, 'name'))->toBe(['Curd', 'Toned milk'])
        ->and($rows[0]['missing'])->not->toBe([])->and($rows[0]['hidden_because'])->toBe('draft')->and($rows[0]['image'])->toBeNull()
        ->and($rows[1])->toMatchArray(['number' => $product->displayNumber(), 'pack_sizes' => 2, 'from_mrp_paise' => 1200, 'missing' => [], 'hidden_because' => null, 'matched_pack_size' => null])
        ->and($rows[1]['brand']['name'])->toBe('Amul')->and($rows[1]['category']['path'])->toBe(['All Milk', 'Milk'])
        ->and($rows[1]['image']['sizes']['thumb'])->toContain("catalog/images/{$image->id}/1/thumb.webp");
});

it('says why customers can\'t see a product', function (): void {
    $milk = shelf();
    $product = Product::factory()->create(['category_id' => $milk->id, 'brand_id' => ($brand = Brand::factory()->create())->id]);
    $why = fn (): ?string => catalogStaff()->getJson(PRODUCTS."/{$product->id}")->json('data.hidden_because');

    expect($why())->toBeNull();
    $brand->update(['status' => 'hidden']);
    expect($why())->toBe('brand');
    Category::query()->whereKey($milk->parent_id)->update(['status' => 'hidden']);
    expect($why())->toBe('category');
});

it('searches by name, brand, number, SKU and barcode, the exact code first', function (): void {
    $amul = Brand::factory()->create(['name' => 'Amul']);
    $curd = Product::factory()->create(['name' => 'Curd', 'brand_id' => $amul->id]);
    $milk = Product::factory()->create(['name' => 'Toned milk']);
    ProductFactory::addPackSize($milk, ['size' => 1, 'unit' => 'l', 'sku' => 'AMUL', 'barcode' => '012345678905']);
    $admin = catalogStaff();
    $names = fn (string $search): array => $admin->getJson(PRODUCTS.'?search='.urlencode($search))->assertOk()->json('data.*.name');

    expect($names('MILK'))->toBe(['Toned milk'])
        ->and($names('mul'))->toBe(['Curd'])
        ->and($names('amul'))->toBe(['Toned milk', 'Curd'])
        ->and($names($curd->displayNumber()))->toBe(['Curd'])
        ->and($names($curd->displayNumber().'-1'))->toBe(['Curd'])
        ->and($names('0123456'))->toBe(['Toned milk'])
        ->and($names('0012345678905'))->toBe(['Toned milk'])
        ->and($names('%'))->toBe([]);
    $admin->getJson(PRODUCTS.'?search=0012345678905')->assertJsonPath('data.0.matched_pack_size', '1 l');
});

it('filters and sorts', function (): void {
    $dairy = Category::factory()->create();
    $milk = Category::factory()->below($dairy)->create();
    $toned = Category::factory()->below($milk)->create();
    $amul = Brand::factory()->create();
    $tax = TaxClass::factory()->create();
    $storage = Attribute::query()->with('values')->where('code', 'storage')->sole();
    $a = Product::factory()->create(['name' => 'A', 'category_id' => $toned->id, 'brand_id' => $amul->id, 'updated_at' => now()->subDays(3)]);
    $b = Product::factory()->create(['name' => 'B', 'unbranded' => true, 'tax_class_id' => $tax->id, 'updated_at' => now()->subDay()]);
    Product::factory()->draft()->create(['name' => 'C', 'updated_at' => now()->subDays(2)]);
    ProductFactory::addPackSize($b, ['unit' => 'kg', 'size' => 1]);
    ProductAnswer::query()->create(['product_id' => $a->id, 'attribute_id' => $storage->id, 'value_id' => $storage->values->firstWhere('code', 'chilled')->id]);
    $admin = catalogStaff();
    $names = fn (string $query): array => $admin->getJson(PRODUCTS.'?'.$query)->assertOk()->json('data.*.name');
    $value = fn (string $attribute, string $code): string => Attribute::query()->where('code', $attribute)->sole()->values->firstWhere('code', $code)->id;

    expect($names("category_id={$dairy->id}"))->toBe(['A'])
        ->and($names("brand_id={$amul->id}"))->toBe(['A'])
        ->and($names('brand_id=none'))->toBe(['B'])
        ->and($names('status=draft'))->toBe(['C'])
        ->and($names("tax_class_id={$tax->id}"))->toBe(['B'])
        ->and($names("attribute_id={$storage->id}"))->toBe(['A'])
        ->and($names('attribute_value_id='.$value('storage', 'chilled')))->toBe(['A'])
        ->and($names('attribute_value_id='.$value('storage', 'frozen')))->toBe([])
        ->and($names('attribute_value_id='.$value('pack_size', 'kg')))->toBe(['B'])
        ->and($names('sort=name&direction=desc'))->toBe(['C', 'B', 'A'])
        ->and($names('sort=updated_at&direction=desc'))->toBe(['B', 'C', 'A'])
        ->and($names('per_page=2&page=2'))->toBe(['C'])
        ->and(catalogErrors($admin->getJson(PRODUCTS.'?brand_id=x&status=gone&sort=id')))->toHaveKeys(['brand_id', 'status', 'sort']);
});

it('needs the same number of queries for one and for many products', function (): void {
    $admin = catalogStaff();
    $queries = function () use ($admin): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $admin->getJson(PRODUCTS)->assertOk();

        return count(DB::getQueryLog());
    };
    $add = fn () => ProductImage::query()->create(['product_id' => Product::factory()->draft()->create(['brand_id' => Brand::factory()->create()->id])->id, 'image_id' => Image::factory()->create()->id, 'position' => 1]);

    $add();
    $queries();
    $one = $queries();
    foreach (range(1, 4) as $_) {
        $add();
    }
    expect($queries())->toBe($one);
});

it('counts products for the masters and protects what they use', function (): void {
    $milk = shelf();
    $brand = Brand::factory()->create();
    $tax = TaxClass::factory()->create();
    $admin = catalogStaff();
    $body = activeBody(['category_id' => $milk->id, 'brand_id' => $brand->id, 'tax_class_id' => $tax->id, 'status' => 'draft', 'pack_sizes' => [packSize(), packSize(['size' => 200])]]);
    $id = $admin->postJson(PRODUCTS, $body)->assertCreated()->json('data.id');
    $attribute = fn (string $code) => $admin->getJson('/admin/v1/catalog/attributes/'.Attribute::query()->where('code', $code)->sole()->id)->json('data');

    $admin->getJson("/admin/v1/catalog/categories/{$milk->parent_id}")->assertJsonPath('data.products', 1);
    $admin->getJson("/admin/v1/catalog/brands/{$brand->id}")->assertJsonPath('data.products', 1);
    $admin->getJson("/admin/v1/catalog/tax-classes/{$tax->id}")->assertJsonPath('data.products', 1);
    expect($attribute('storage'))->toMatchArray(['products' => 1, 'products_without_answer' => 0])
        ->and(array_column($attribute('storage')['values'], 'products', 'code'))->toBe(['room_temperature' => 0, 'chilled' => 1, 'frozen' => 0])
        ->and($attribute('pack_size')['products'])->toBe(1)
        ->and(array_column($attribute('pack_size')['values'], 'products', 'code'))->toMatchArray(['ml' => 1, 'kg' => 0]);

    $admin->deleteJson("/admin/v1/catalog/categories/{$milk->id}")->assertConflict()->assertJsonPath('code', 'CATEGORY_NOT_EMPTY');
    $admin->deleteJson("/admin/v1/catalog/brands/{$brand->id}")->assertConflict()->assertJsonPath('products', 1);
    $admin->deleteJson("/admin/v1/catalog/tax-classes/{$tax->id}")->assertConflict()->assertJsonPath('products', 1);

    $admin->deleteJson(PRODUCTS."/{$id}")->assertNoContent();
    expect($attribute('storage')['products'])->toBe(0)->and($attribute('pack_size')['products'])->toBe(0);
    foreach (["categories/{$milk->id}", "brands/{$brand->id}", "tax-classes/{$tax->id}"] as $path) {
        $admin->deleteJson("/admin/v1/catalog/{$path}")->assertNoContent();
    }
});

it('sorts brands by their number of products', function (): void {
    [$none, $two, $one] = [Brand::factory()->create(['name' => 'A']), Brand::factory()->create(['name' => 'B']), Brand::factory()->create(['name' => 'C'])];
    Product::factory()->count(2)->create(['brand_id' => $two->id]);
    Product::factory()->create(['brand_id' => $one->id]);

    expect(catalogStaff()->getJson('/admin/v1/catalog/brands?sort=products&direction=desc')->assertOk()->json('data.*.name'))->toBe(['B', 'C', 'A']);
});

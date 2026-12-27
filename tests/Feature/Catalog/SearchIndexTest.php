<?php

declare(strict_types=1);

use App\Modules\Catalog\Application\Search\IndexProducts;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/*
 * KAN-412 (CAT-B6.1): the search index follows every change of a product, brand and category.
 */

require_once __DIR__.'/../../Support/shop.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->indexed = fn (): array => DB::table('catalog.product_search')->orderBy('name')->pluck('name')->all();
    $this->staff = catalogStaff();
});

it('follows a product from draft to active, renamed and hidden', function (): void {
    $id = $this->staff->postJson('/admin/v1/catalog/products', draftBody(['name' => 'Toned milk']))->assertCreated()->json('data.id');
    expect(($this->indexed)())->toBe([]);

    $product = $this->staff->postJson('/admin/v1/catalog/products', activeBody(['name' => 'Fresh Paneer']))->assertCreated()->json('data');
    expect(($this->indexed)())->toBe(['fresh paneer'])
        ->and(DB::table('catalog.search_words')->where('product_id', $product['id'])->pluck('word')->all())->toContain('fresh', 'paneer');

    $product = $this->staff->patchJson("/admin/v1/catalog/products/{$product['id']}", formOf($product, ['name' => 'Malai Paneer']))->assertOk()->json('data');
    expect(($this->indexed)())->toBe(['malai paneer'])
        ->and(DB::table('catalog.search_words')->where('word', 'fresh')->exists())->toBeFalse();

    $this->staff->postJson("/admin/v1/catalog/products/{$product['id']}/hide", ['version' => $product['version']])->assertOk();
    expect(($this->indexed)())->toBe([])->and(DB::table('catalog.search_words')->count())->toBe(0)
        ->and(Product::query()->whereKey($id)->exists())->toBeTrue();
});

it('follows a new name of the brand and of the category', function (): void {
    $brand = Brand::factory()->create(['name' => 'Amul']);
    $category = Category::factory()->below(Category::factory()->create())->create(['name' => 'Milk']);
    $product = Product::factory()->create(['name' => 'Toned', 'brand_id' => $brand->id, 'category_id' => $category->id]);
    app(IndexProducts::class)([$product->id]);
    $finds = fn (string $word): bool => DB::table('catalog.product_search')->whereRaw('document @@ ?::tsquery', ["'{$word}'"])->exists();
    expect($finds('amul'))->toBeTrue()->and($finds('milk'))->toBeTrue();

    $this->staff->patchJson("/admin/v1/catalog/brands/{$brand->id}", ['name' => 'Nandini', 'price_rule' => 'up_to_mrp', 'max_discount_percent' => null,
        'registered' => false, 'status' => 'active', 'version' => 1])->assertOk();
    $this->staff->patchJson("/admin/v1/catalog/categories/{$category->id}", ['name' => 'Dairy drinks', 'parent_id' => $category->parent_id,
        'product_group' => null, 'food' => null, 'status' => 'active', 'version' => 1])->assertOk();

    expect($finds('amul'))->toBeFalse()->and($finds('nandini'))->toBeTrue()->and($finds('milk'))->toBeFalse()->and($finds('dairy'))->toBeTrue();
});

it('makes everything again and deletes old counts', function (): void {
    $product = Product::factory()->create(['name' => 'Curd']);
    $hidden = Product::factory()->create(['name' => 'Old', 'status' => 'active']);
    app(IndexProducts::class)([$hidden->id]);
    $hidden->update(['status' => 'hidden']);
    DB::table('catalog.search_synonyms')->insert(['id' => str_repeat('0', 26), 'word' => 'gone', 'means' => 'away']);
    foreach ([89, 91] as $days) {
        DB::table('catalog.search_counts')->insert(['store_id' => $product->id, 'day' => now()->subDays($days)->toDateString(), 'words' => "{$days} days"]);
    }

    searchable();

    expect(($this->indexed)())->toBe(['curd'])
        ->and(DB::table('catalog.search_synonyms')->where('word', 'gone')->exists())->toBeFalse()
        ->and((array) DB::table('catalog.search_synonyms')->where('word', 'aloo')->first(['means', 'except']))->toBe(['means' => 'potato', 'except' => 'sweet potato'])
        ->and(DB::table('catalog.search_counts')->pluck('words')->all())->toBe(['89 days']);
});

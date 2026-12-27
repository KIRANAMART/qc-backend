<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Partners\Domain\Models\VendorLocation;
use Database\Factories\ProductFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-408 (CAT-B4.1): the catalog a vendor picks products from, under /vendor/v1/catalog.
 */

require_once __DIR__.'/../../Support/catalog.php';
require_once __DIR__.'/../../Support/products.php';
require_once __DIR__.'/../../Support/partners.php';
require_once __DIR__.'/../../Support/listings.php';

uses(RefreshDatabase::class);

const SHELVES = '/vendor/v1/catalog';

beforeEach(function (): void {
    $this->vendor = Vendor::factory()->create();
    $this->shop = VendorLocation::factory()->open()->create(['vendor_id' => $this->vendor->id]);
    $this->second = VendorLocation::factory()->create(['vendor_id' => $this->vendor->id]);
});

it('lists only what is on sale in the product groups of the vendor', function (): void {
    $product = milk('Curd');
    $product->brand->update(['price_rule' => 'max_discount', 'max_discount_percent' => 10]);
    milk('Draft', ['status' => 'draft']);
    milk('Hidden', ['status' => 'hidden']);
    milk('Hidden brand')->brand->update(['status' => 'hidden']);
    milk('No size')->variants[0]->update(['status' => 'hidden']);
    $below = shelf('Hidden shelf', 'dairy');
    $below->update(['status' => 'hidden']);
    milk('Hidden category', ['category_id' => $below->id]);
    milk('Shampoo', ['category_id' => shelf('Care', 'frozen', false)->id]);
    milk('Butter', ['brand_id' => null, 'unbranded' => true]);
    $me = vendorPortal($this->vendor);

    $response = $me->getJson(SHELVES.'/products')->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('meta.outside_groups', []);
    expect(array_column($response->json('data'), 'name'))->toBe(['Butter', 'Curd'])
        ->and($response->json('data.1.brand'))->toMatchArray(['price_rule' => 'max_discount', 'max_discount_percent' => 10])
        ->and($response->json('data.1.category.path'))->toBe(['All Milk', 'Milk']);

    $me->getJson(SHELVES.'/products?search=shampoo')->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.outside_groups', ['All Care']);
    $me->getJson(SHELVES.'/products?search=hidden')->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.outside_groups', []);
});

it('says what is in the products of the vendor already', function (): void {
    $other = Vendor::factory()->create();
    $some = milk('Curd');
    ProductFactory::addPackSize($some, ['size' => 1, 'unit' => 'l']);
    $here = listing($this->vendor, $some, $this->shop);
    $all = milk('Butter');
    listing($this->vendor, $all, $this->shop);
    listing($this->vendor, $all, $this->second);
    $none = milk('Ghee');
    listing($other, $none, VendorLocation::factory()->create(['vendor_id' => $other->id]), 5000, 1);
    $me = vendorPortal($this->vendor);
    $names = fn (string $query): array => array_column($me->getJson(SHELVES."/products?{$query}")->assertOk()->json('data'), 'added', 'name');

    expect($names(''))->toBe(['Butter' => 'all', 'Curd' => 'some', 'Ghee' => 'none'])
        ->and($names('show=added'))->toBe(['Butter' => 'all', 'Curd' => 'some'])
        ->and($names('show=not_added'))->toBe(['Ghee' => 'none'])
        ->and($names('search=curd%201l'))->toBe(['Curd' => 'some'])
        ->and($names("brand_id={$none->brand_id}"))->toBe(['Ghee' => 'none']);
    $me->getJson(SHELVES.'/products?search=curd')->assertJsonPath('data.0.pack_sizes.0.listings', [['listing_id' => $here->id, 'location_id' => $this->shop->id]])
        ->assertJsonPath('data.0.pack_sizes.1.listings', []);
    expect($me->getJson(SHELVES.'/products')->getContent())->not->toContain($other->id);
});

it('shows a product with its label', function (): void {
    $product = milk('Curd', ['label_maker' => 'Test Dairy, Pune', 'label_ingredients' => 'Milk.', 'description' => 'Set curd.']);
    $me = vendorPortal($this->vendor);

    $me->getJson(SHELVES."/products/{$product->displayNumber()}")->assertOk()
        ->assertJsonPath('data.product.id', $product->id)->assertJsonPath('data.product.pack_sizes.0.label', '500 ml')
        ->assertJsonPath('data.label.maker', 'Test Dairy, Pune')->assertJsonPath('data.description', 'Set curd.')->assertJsonPath('data.images', []);
    $product->update(['status' => 'hidden']);
    $me->getJson(SHELVES."/products/{$product->id}")->assertConflict()->assertJsonPath('code', 'PRODUCT_NOT_ON_SALE');
    $product->update(['status' => 'draft']);
    $me->getJson(SHELVES."/products/{$product->id}")->assertNotFound();
    $me->getJson(SHELVES.'/products/'.milk('Shampoo', ['category_id' => shelf('Care', 'frozen', false)->id])->id)
        ->assertForbidden()->assertJsonPath('code', 'VENDOR_GROUP_NOT_ALLOWED');
});

it('lists the categories and brands the vendor can use', function (): void {
    milk();
    shelf('Care', 'frozen', false);
    Category::factory()->create(['name' => 'Empty main', 'status' => 'hidden']);
    Brand::factory()->create(['name' => 'Unused']);
    Brand::factory()->create(['name' => 'Unused and hidden', 'status' => 'hidden']);
    $me = vendorPortal($this->vendor);

    $rows = $me->getJson(SHELVES.'/categories')->assertOk()->json('data');
    expect(array_column($rows, 'holds_products', 'name'))->toBe(['All Milk' => false, 'Milk' => true])
        ->and($rows[1])->toMatchArray(['path' => ['All Milk', 'Milk'], 'food' => true, 'medicine' => false]);
    $me->getJson(SHELVES.'/brands')->assertOk()->assertJsonCount(2, 'data');
    $me->getJson(SHELVES.'/brands?with_products=1')->assertOk()->assertJsonCount(1, 'data');
    $me->getJson(SHELVES.'/brands?search=unus')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Unused');
});

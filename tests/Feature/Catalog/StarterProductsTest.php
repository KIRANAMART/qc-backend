<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

/*
 * KAN-382 (CAT-I3): Database/Starter/products.csv, the first products of the shop. Staff import the file on the screen,
 * so it has to pass the real import, on the categories of catalog:seed-categories.
 */

require_once __DIR__.'/../../Support/catalog.php';
require_once __DIR__.'/../../Support/product-files.php';
require_once __DIR__.'/../../Support/local-files.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    useOwnLocalDisk();
    Notification::fake();
    $this->artisan('catalog:seed-categories')->assertSuccessful();
});
afterEach(fn () => deleteOwnLocalDisk());

function starterProducts(): string
{
    return (string) file_get_contents(app_path('Modules/Catalog/Database/Starter/products.csv'));
}

it('imports every starter product as a draft, and nothing twice', function (): void {
    $rows = rowsOf(starterProducts());
    $names = array_unique(array_column($rows, 'name'));
    expect(count($names))->toBeGreaterThan(500);
    $admin = catalogStaff();

    $first = importFile($admin, starterProducts(), 'add_new');
    expect(importProblems($admin, $first['id']))->toBe([])
        ->and($first['status'])->toBe('done')
        ->and($first['counts'])->toMatchArray(['new' => count($names), 'left_out' => 0])
        ->and(ProductVariant::query()->count())->toBe(count($rows))
        // Customers must not see one of them before staff filled in the label, the tax class and a photo.
        ->and(Product::query()->where('status', '<>', 'draft')->count())->toBe(0);

    // No drugs: staff add those with a pharmacist.
    $empty = Category::query()
        ->whereNotIn('id', Category::query()->whereNotNull('parent_id')->select('parent_id'))
        ->whereNotIn('id', Product::query()->select('category_id'));
    expect($empty->orderBy('slug')->pluck('slug')->all())->toBe(['cold-and-cough', 'pain-relief', 'stomach-care']);

    $second = checkFile($admin, starterProducts(), 'add_new')->assertOk()->json('data');
    expect($admin->getJson(IMPORTS."/{$second['id']}")->json('data.counts'))->toMatchArray(['new' => 0, 'left_out' => count($names)]);
});

it('says only what is true for the product itself, not what has to be read from a real pack', function (): void {
    expect(array_keys(rowsOf(starterProducts())[0]))
        ->toBe(['name', 'brand', 'category', 'sold_as', 'status', 'food_type', 'storage', 'size', 'unit', 'mrp']);
});

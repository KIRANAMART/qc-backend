<?php

declare(strict_types=1);

use App\Modules\Catalog\Application\Categories\CategoryNode;
use App\Modules\Catalog\Application\Categories\CustomerCategoryCache;
use App\Modules\Catalog\Domain\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/*
 * KAN-402 (CAT-B1.1): GET /customer/v1/catalog/categories, cached and cleared on every change.
 */

require_once __DIR__.'/../../Support/catalog.php';

uses(RefreshDatabase::class);

const SHOP_CATEGORIES = '/customer/v1/catalog/categories';

/** Queries on the categories table while the customer reads the tree. */
function categoryQueries(): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    test()->getJson(SHOP_CATEGORIES)->assertOk();
    DB::disableQueryLog();

    return count(array_filter(DB::getQueryLog(), fn (array $query): bool => str_contains($query['query'], 'categories')));
}

it('shows active categories as a tree, without login and without staff fields', function (): void {
    $dairy = Category::factory()->create(['name' => 'Dairy']);
    $milk = Category::factory()->below($dairy)->create(['name' => 'Milk']);
    $toned = Category::factory()->below($milk)->create(['name' => 'Toned milk']);
    Category::factory()->below($dairy)->hidden()->create(['name' => 'Eggs']);
    $pets = Category::factory()->hidden()->create(['name' => 'Pets']);
    Category::factory()->below($pets)->create(['name' => 'Dog food']);

    $this->getJson(SHOP_CATEGORIES)->assertOk()->assertExactJson(['data' => [[
        'id' => $dairy->id, 'name' => 'Dairy', 'slug' => 'dairy', 'image' => null, 'children' => [[
            'id' => $milk->id, 'name' => 'Milk', 'slug' => 'milk', 'image' => null, 'children' => [[
                'id' => $toned->id, 'name' => 'Toned milk', 'slug' => 'toned-milk', 'image' => null, 'children' => [],
            ]],
        ]],
    ]]]);
});

it('reads the tree once and then serves it from the cache', function (): void {
    Category::factory()->create();

    expect(categoryQueries())->toBe(1)->and(categoryQueries())->toBe(0)->and(categoryQueries())->toBe(0);
});

it('shows every change at once', function (): void {
    $dairy = Category::factory()->create(['name' => 'Dairy']);
    $snacks = Category::factory()->create(['name' => 'Snacks']);
    $admin = catalogStaff();
    $names = fn (): array => $this->getJson(SHOP_CATEGORIES)->json('data.*.name');
    $path = '/admin/v1/catalog/categories';
    expect($names())->toBe(['Dairy', 'Snacks']);

    $id = $admin->postJson($path, ['name' => 'Frozen', 'parent_id' => null, 'product_group' => 'frozen', 'slug' => 'frozen', 'status' => 'active'])->json('data.id');
    expect($names())->toBe(['Dairy', 'Snacks', 'Frozen']);

    $admin->patchJson("{$path}/{$id}", ['name' => 'Frozen food', 'parent_id' => null, 'product_group' => 'frozen', 'status' => 'active', 'version' => 1])->assertOk();
    expect($names())->toBe(['Dairy', 'Snacks', 'Frozen food']);

    $admin->postJson("{$path}/reorder", ['parent_id' => null, 'category_ids' => [$id, $snacks->id, $dairy->id], 'version' => $admin->getJson($path)->json('meta.main_version')])->assertOk();
    expect($names())->toBe(['Frozen food', 'Snacks', 'Dairy']);

    $admin->patchJson("{$path}/{$snacks->id}", ['name' => 'Snacks', 'parent_id' => null, 'product_group' => 'grocery', 'status' => 'hidden', 'version' => 1])->assertOk();
    expect($names())->toBe(['Frozen food', 'Dairy']);

    $admin->deleteJson("{$path}/{$id}")->assertNoContent();
    expect($names())->toBe(['Dairy']);
});

it('keeps the cache when a change is refused or rolled back', function (): void {
    $dairy = Category::factory()->create();
    Category::factory()->below($dairy)->create();
    $admin = catalogStaff();
    categoryQueries();

    $admin->deleteJson("/admin/v1/catalog/categories/{$dairy->id}")->assertConflict();
    try {
        DB::transaction(function (): void {
            app(CustomerCategoryCache::class)->clearAfterCommit();
            throw new RuntimeException('rolled back');
        });
    } catch (RuntimeException) {
    }

    expect(categoryQueries())->toBe(0);
});

it('never keeps an old tree that a slow reader stores after a change', function (): void {
    $cache = app(CustomerCategoryCache::class);

    // The reader has loaded the old tree; the change is saved before the reader stores it.
    $cache->remember(function () use ($cache): array {
        $cache->clearAfterCommit();

        return [new CategoryNode('1', 'Old', 'old')];
    });

    expect($cache->remember(fn (): array => [new CategoryNode('1', 'New', 'new')])[0]->name)->toBe('New');
});

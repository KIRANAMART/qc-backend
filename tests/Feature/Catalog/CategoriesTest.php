<?php

declare(strict_types=1);

use App\Modules\Catalog\Application\Shared\CatalogTransaction;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Partners\Contracts\ProductGroup;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/*
 * KAN-402 (CAT-B1.1): the category tree under /admin/v1/catalog/categories. The customer side is in
 * CustomerCategoriesTest.
 */

require_once __DIR__.'/../../Support/catalog.php';

uses(RefreshDatabase::class);

const CATEGORIES = '/admin/v1/catalog/categories';

/** Dairy > Milk > Toned milk, Dairy > Eggs, and Snacks. */
function dairyTree(): array
{
    $dairy = Category::factory()->create(['name' => 'Dairy', 'product_group' => ProductGroup::Dairy]);
    $milk = Category::factory()->below($dairy)->create(['name' => 'Milk']);

    return [
        'dairy' => $dairy,
        'milk' => $milk,
        'toned' => Category::factory()->below($milk)->create(['name' => 'Toned milk']),
        'eggs' => Category::factory()->below($dairy)->create(['name' => 'Eggs']),
        'snacks' => Category::factory()->create(['name' => 'Snacks']),
    ];
}

function categoryBody(array $overrides = []): array
{
    return ['name' => 'Frozen food', 'parent_id' => null, 'product_group' => 'frozen', 'slug' => 'frozen-food', 'status' => 'active', ...$overrides];
}

/** The edit form of a saved category, plus the changes. */
function categoryEdit(Category $category, array $overrides = []): array
{
    $category->refresh();

    return [
        'name' => $category->name, 'parent_id' => $category->parent_id, 'product_group' => $category->product_group?->value,
        'status' => $category->status->value, 'version' => $category->version, ...$overrides,
    ];
}

// ---- Read --------------------------------------------------------------------------------------

it('lists the whole tree in display order with counts of everything below', function (): void {
    $tree = dairyTree();
    catalogProducts([$tree['toned']->id => 16, $tree['eggs']->id => 26]);

    $response = catalogStaff()->getJson(CATEGORIES)->assertOk()
        ->assertJsonPath('meta.total', 5)->assertJsonPath('meta.main_categories', 2);

    expect($response->json('data.*.name'))->toBe(['Dairy', 'Milk', 'Toned milk', 'Eggs', 'Snacks'])
        ->and($response->json('data.*.level'))->toBe([1, 2, 3, 2, 1])
        ->and($response->json('data.*.products'))->toBe([42, 16, 16, 26, 0])
        ->and($response->json('data.*.sub_categories'))->toBe([3, 1, 0, 0, 0])
        ->and($response->json('data.*.product_group'))->toBe(['dairy', 'dairy', 'dairy', 'dairy', 'grocery'])
        ->and($response->json('data.2.path'))->toBe(['Dairy', 'Milk', 'Toned milk']);
});

it('shows one category and marks everything below a hidden one as not visible', function (): void {
    $tree = dairyTree();
    $tree['milk']->update(['status' => 'hidden']);
    $admin = catalogStaff();

    $admin->getJson(CATEGORIES."/{$tree['toned']->id}")->assertOk()
        ->assertJsonPath('data.status', 'active')->assertJsonPath('data.visible', false);
    $admin->getJson(CATEGORIES."/{$tree['eggs']->id}")->assertOk()->assertJsonPath('data.visible', true);
    $admin->getJson(CATEGORIES.'/01KCXNKN0WN000000000000000')->assertNotFound()->assertJsonPath('code', 'NOT_FOUND');
});

// ---- Permissions -------------------------------------------------------------------------------

it('needs a signed-in staff member and the permission on every endpoint', function (string $method, string $path): void {
    $category = Category::factory()->create();
    $path = CATEGORIES.str_replace('{id}', $category->id, $path);

    $this->json($method, $path)->assertUnauthorized();
    catalogStaff('support')->json($method, $path, categoryBody())->assertForbidden();
    expect(Category::query()->count())->toBe(1);
})->with([
    'list' => ['GET', ''], 'show' => ['GET', '/{id}'], 'create' => ['POST', ''],
    'update' => ['PATCH', '/{id}'], 'delete' => ['DELETE', '/{id}'], 'reorder' => ['POST', '/reorder'],
]);

it('lets a city role look but not change, because all cities share the tree', function (): void {
    $category = Category::factory()->create();
    $staff = catalogCityStaff();

    $staff->getJson(CATEGORIES)->assertOk()->assertJsonCount(1, 'data');
    foreach ([['POST', ''], ['PATCH', "/{$category->id}"], ['DELETE', "/{$category->id}"], ['POST', '/reorder']] as [$method, $path]) {
        $staff->json($method, CATEGORIES.$path, [])->assertForbidden()
            ->assertJsonPath('detail', 'Only staff with access to all cities can change the catalog.');
    }
    expect($category->refresh()->trashed())->toBeFalse();
});

// ---- Create ------------------------------------------------------------------------------------

it('creates a main category and a sub-category, last among its neighbours, with audit entries', function (): void {
    $tree = dairyTree();
    $admin = catalogStaff('admin', ['name' => 'Ravi Kumar']);

    $admin->postJson(CATEGORIES, categoryBody(['name' => '  Frozen   food ']))->assertCreated()
        ->assertJsonPath('data.name', 'Frozen food')->assertJsonPath('data.level', 1)
        ->assertJsonPath('data.product_group', 'frozen')->assertJsonPath('data.version', 1)
        ->assertJsonPath('data.updated_by', 'Ravi Kumar');
    $paneer = $admin->postJson(CATEGORIES, categoryBody(['name' => 'Paneer', 'slug' => 'paneer', 'parent_id' => $tree['dairy']->id, 'product_group' => null]))
        ->assertCreated()->assertJsonPath('data.product_group', 'dairy')->json('data.id');

    expect($admin->getJson(CATEGORIES)->json('data.*.name'))->toBe(['Dairy', 'Milk', 'Toned milk', 'Eggs', 'Paneer', 'Snacks', 'Frozen food']);

    $entry = AuditEntry::query()->where('subject_id', $paneer)->sole();
    expect($entry->module)->toBe('catalog')->and($entry->action)->toBe('category.created')
        ->and($entry->city_id)->toBeNull()
        ->and($entry->changes['parent'])->toEqual(['from' => null, 'to' => 'Dairy']);
});

it('checks every field on create', function (array $overrides, string $field, string $message): void {
    expect(catalogErrors(catalogStaff()->postJson(CATEGORIES, categoryBody($overrides))))->toBe([$field => $message])
        ->and(Category::query()->count())->toBe(0);
})->with([
    'short name' => [['name' => 'D'], 'name', 'Enter 2 to 60 letters.'],
    'only signs' => [['name' => 'D &'], 'name', 'Enter 2 to 60 letters.'],
    'markup' => [['name' => '<b>Dairy</b>'], 'name', 'Enter 2 to 60 letters.'],
    'long name' => [['name' => str_repeat('a', 61)], 'name', 'Enter 2 to 60 letters.'],
    'no group' => [['product_group' => null], 'product_group', 'Pick a product group.'],
    'unknown group' => [['product_group' => 'toys'], 'product_group', 'Pick a product group.'],
    'bad slug' => [['slug' => 'd%airy'], 'slug', 'Use small letters, numbers and hyphens, 2 to 80.'],
    'slug with capital' => [['slug' => 'Dairy'], 'slug', 'Use small letters, numbers and hyphens, 2 to 80.'],
    'slug with two hyphens' => [['slug' => 'dairy--milk'], 'slug', 'Use small letters, numbers and hyphens, 2 to 80.'],
    'unknown status' => [['status' => 'draft'], 'status', 'Pick Active or Hidden.'],
    'unknown parent' => [['parent_id' => '01kcxnkn0wn000000000000000', 'product_group' => null], 'parent_id', 'This category does not exist any more. Pick another one.'],
]);

it('accepts the names shops really use', function (string $name): void {
    catalogStaff()->postJson(CATEGORIES, categoryBody(['name' => $name]))->assertCreated()->assertJsonPath('data.name', $name);
})->with(['Dairy, bread & eggs', 'Baby care 0-2', 'दूध और दही', 'Men\'s grooming']);

it('refuses a product group below level 1', function (): void {
    $tree = dairyTree();

    expect(catalogErrors(catalogStaff()->postJson(CATEGORIES, categoryBody(['parent_id' => $tree['dairy']->id]))))
        ->toBe(['product_group' => 'Only a main category has a product group. Sub-categories follow it.']);
});

it('keeps names unique under one parent and web addresses unique in the whole tree', function (): void {
    $tree = dairyTree();
    $admin = catalogStaff();
    $below = fn (string $parent, string $name, string $slug) => $admin->postJson(CATEGORIES, categoryBody([
        'parent_id' => $tree[$parent]->id, 'product_group' => null, 'name' => $name, 'slug' => $slug,
    ]));

    expect(catalogErrors($below('dairy', 'MILK', 'milk')))->toBe([
        'slug' => 'This web address is taken.', 'name' => 'Dairy already has a sub-category called Milk.',
    ])->and(catalogErrors($admin->postJson(CATEGORIES, categoryBody(['name' => 'snacks']))))
        ->toBe(['name' => 'There is already a main category called Snacks.']);

    // The same name under another parent is fine.
    $below('snacks', 'Milk', 'milk-snacks')->assertCreated();
});

it('has unique indexes behind the checks', function (string $column, string $value): void {
    $first = Category::factory()->create(['name' => 'Dairy', 'slug' => 'dairy']);

    expect(fn () => DB::transaction(fn () => Category::factory()->create([$column => $value])))
        ->toThrow(UniqueConstraintViolationException::class);
    expect($first->exists)->toBeTrue();
})->with([['name', 'DAIRY'], ['slug', 'dairy']]);

it('stops at three levels and never below a category that holds products', function (): void {
    $tree = dairyTree();
    catalogProducts([$tree['eggs']->id => 26]);
    $admin = catalogStaff();
    $body = fn (string $parent): array => categoryBody(['parent_id' => $tree[$parent]->id, 'product_group' => null]);

    $admin->postJson(CATEGORIES, $body('toned'))->assertConflict()->assertJsonPath('code', 'CATEGORY_TOO_DEEP');
    $admin->postJson(CATEGORIES, $body('eggs'))->assertConflict()
        ->assertJsonPath('code', 'CATEGORY_HAS_PRODUCTS')->assertJsonPath('products', 26);
    expect(Category::query()->count())->toBe(5);
});

// ---- Update ------------------------------------------------------------------------------------

it('updates a category, audits only what changed and leaves the web address alone', function (): void {
    $tree = dairyTree();
    $admin = catalogStaff();
    $path = CATEGORIES."/{$tree['eggs']->id}";

    $admin->patchJson($path, categoryEdit($tree['eggs'], ['name' => 'Farm eggs', 'status' => 'hidden', 'slug' => 'eggs']))->assertOk()
        ->assertJsonPath('data.name', 'Farm eggs')->assertJsonPath('data.slug', 'eggs')->assertJsonPath('data.version', 2);
    expect(AuditEntry::query()->where('action', 'category.updated')->sole()->changes)->toEqual([
        'name' => ['from' => 'Eggs', 'to' => 'Farm eggs'], 'status' => ['from' => 'active', 'to' => 'hidden'],
    ]);

    expect(catalogErrors($admin->patchJson($path, categoryEdit($tree['eggs'], ['slug' => 'farm-eggs']))))
        ->toBe(['slug' => 'The web address can\'t change after the category was created.']);

    // Nothing changed: no new version, no audit entry.
    $admin->patchJson($path, categoryEdit($tree['eggs']))->assertOk()->assertJsonPath('data.version', 2);
    expect(AuditEntry::query()->where('action', 'category.updated')->count())->toBe(1);
});

it('stops the second of two people editing the same category and says who was first', function (): void {
    $category = Category::factory()->create(['name' => 'Dairy']);
    $old = categoryEdit($category, ['name' => 'Second edit']);

    catalogStaff('admin', ['name' => 'Sana Qureshi'])->patchJson(CATEGORIES."/{$category->id}", categoryEdit($category, ['name' => 'First edit']))->assertOk();
    catalogStaff()->patchJson(CATEGORIES."/{$category->id}", $old)->assertConflict()
        ->assertJsonPath('code', 'CATEGORY_VERSION_CONFLICT')->assertJsonPath('changed_by', 'Sana Qureshi');

    expect($category->refresh()->name)->toBe('First edit');
});

it('moves a category with everything below it to the end of another parent', function (): void {
    $tree = dairyTree();
    Category::factory()->below($tree['snacks'])->create(['name' => 'Chips']);
    $admin = catalogStaff();

    $admin->patchJson(CATEGORIES."/{$tree['milk']->id}", categoryEdit($tree['milk'], ['parent_id' => $tree['snacks']->id]))->assertOk()
        ->assertJsonPath('data.path', ['Snacks', 'Milk'])->assertJsonPath('data.product_group', 'grocery');

    expect($admin->getJson(CATEGORIES)->json('data.*.name'))->toBe(['Dairy', 'Eggs', 'Snacks', 'Chips', 'Milk', 'Toned milk'])
        ->and($tree['eggs']->refresh()->position)->toBe(1);
});

it('turns a sub-category into a main category and back', function (): void {
    $tree = dairyTree();
    $admin = catalogStaff();
    $path = CATEGORIES."/{$tree['eggs']->id}";

    expect(catalogErrors($admin->patchJson($path, categoryEdit($tree['eggs'], ['parent_id' => null]))))->toBe(['product_group' => 'Pick a product group.']);
    $admin->patchJson($path, categoryEdit($tree['eggs'], ['parent_id' => null, 'product_group' => 'dairy']))->assertOk()->assertJsonPath('data.level', 1);
    $admin->patchJson($path, categoryEdit($tree['eggs'], ['parent_id' => $tree['dairy']->id, 'product_group' => null]))->assertOk()->assertJsonPath('data.level', 2);
});

it('refuses moves that break the tree', function (): void {
    $tree = dairyTree();
    catalogProducts([$tree['eggs']->id => 26]);
    $admin = catalogStaff();
    $move = fn (string $category, ?string $parent, array $more = []) => $admin->patchJson(CATEGORIES."/{$tree[$category]->id}",
        categoryEdit($tree[$category], ['parent_id' => $parent === null ? null : $tree[$parent]->id, 'product_group' => null, ...$more]));

    // Into itself or below itself.
    expect(catalogErrors($move('milk', 'milk')))->toBe(['parent_id' => 'A category can\'t be inside itself.'])
        ->and(catalogErrors($move('milk', 'toned')))->toBe(['parent_id' => 'A category can\'t be inside itself.']);

    // Dairy brings two more levels with it.
    $move('dairy', 'snacks')->assertConflict()->assertJsonPath('code', 'CATEGORY_TOO_DEEP');
    $move('toned', 'eggs')->assertConflict()->assertJsonPath('code', 'CATEGORY_HAS_PRODUCTS');

    // Products never sit on level 1.
    $move('eggs', null, ['product_group' => 'dairy'])->assertConflict()->assertJsonPath('code', 'CATEGORY_HAS_PRODUCTS');
    expect($tree['eggs']->refresh()->parent_id)->toBe($tree['dairy']->id);
});

it('locks the product group while products are inside, also when a move would change it', function (): void {
    $tree = dairyTree();
    catalogProducts([$tree['toned']->id => 16]);
    $admin = catalogStaff();

    $admin->patchJson(CATEGORIES."/{$tree['dairy']->id}", categoryEdit($tree['dairy'], ['product_group' => 'grocery']))
        ->assertConflict()->assertJsonPath('code', 'CATEGORY_GROUP_LOCKED')->assertJsonPath('products', 16);
    $admin->patchJson(CATEGORIES."/{$tree['milk']->id}", categoryEdit($tree['milk'], ['parent_id' => $tree['snacks']->id]))
        ->assertConflict()->assertJsonPath('code', 'CATEGORY_GROUP_LOCKED');

    // Without products both are fine.
    $admin->patchJson(CATEGORIES."/{$tree['snacks']->id}", categoryEdit($tree['snacks'], ['product_group' => 'dairy']))->assertOk();
    // And now the group stays the same, so the move is fine too.
    $admin->patchJson(CATEGORIES."/{$tree['milk']->id}", categoryEdit($tree['milk'], ['parent_id' => $tree['snacks']->id]))->assertOk();
});

// ---- Delete ------------------------------------------------------------------------------------

it('does not delete a category with products or sub-categories', function (): void {
    $tree = dairyTree();
    catalogProducts([$tree['toned']->id => 38]);
    $admin = catalogStaff();

    $admin->deleteJson(CATEGORIES."/{$tree['milk']->id}")->assertConflict()->assertJsonPath('code', 'CATEGORY_NOT_EMPTY')
        ->assertJsonPath('sub_categories', 1)->assertJsonPath('products', 38);
    $admin->deleteJson(CATEGORIES."/{$tree['toned']->id}")->assertConflict()
        ->assertJsonPath('sub_categories', 0)->assertJsonPath('products', 38);
    $admin->deleteJson(CATEGORIES."/{$tree['dairy']->id}")->assertConflict()->assertJsonPath('sub_categories', 3);

    expect(Category::query()->count())->toBe(5);
});

it('deletes an empty category softly and never gives its web address away', function (): void {
    $tree = dairyTree();
    $admin = catalogStaff();

    $admin->deleteJson(CATEGORIES."/{$tree['milk']->id}")->assertConflict();
    $admin->deleteJson(CATEGORIES."/{$tree['toned']->id}")->assertNoContent();
    $admin->deleteJson(CATEGORIES."/{$tree['milk']->id}")->assertNoContent();

    $admin->getJson(CATEGORIES."/{$tree['milk']->id}")->assertNotFound();
    $admin->deleteJson(CATEGORIES."/{$tree['milk']->id}")->assertNotFound();
    expect($tree['eggs']->refresh()->position)->toBe(1)
        ->and(AuditEntry::query()->where('action', 'category.deleted')->count())->toBe(2);

    // The name is free again, the web address is not.
    $again = categoryBody(['name' => 'Milk', 'parent_id' => $tree['dairy']->id, 'product_group' => null, 'slug' => 'milk']);
    expect(catalogErrors($admin->postJson(CATEGORIES, $again)))->toBe(['slug' => 'This web address is taken.']);
    $admin->postJson(CATEGORIES, [...$again, 'slug' => 'fresh-milk'])->assertCreated();
});

it('keeps a main category that attributes are used in', function (): void {
    $tree = dairyTree();
    $attribute = Attribute::factory()->create(['name' => 'Flavour', 'used_in' => 'main_categories']);
    $attribute->categories()->attach($tree['snacks']->id);
    $admin = catalogStaff();

    $admin->deleteJson(CATEGORIES."/{$tree['snacks']->id}")->assertConflict()
        ->assertJsonPath('code', 'CATEGORY_USED_BY_ATTRIBUTES')->assertJsonPath('attributes', ['Flavour'])
        ->assertJsonPath('detail', fn (string $detail): bool => str_contains($detail, 'Flavour. Change their "Used in" first.'));
    $admin->patchJson(CATEGORIES."/{$tree['snacks']->id}", categoryEdit($tree['snacks'], ['parent_id' => $tree['dairy']->id, 'product_group' => null]))
        ->assertConflict()->assertJsonPath('code', 'CATEGORY_USED_BY_ATTRIBUTES');
});

// ---- Reorder -----------------------------------------------------------------------------------

it('reorders main categories and sub-categories', function (): void {
    $tree = dairyTree();
    $admin = catalogStaff();
    $list = $admin->getJson(CATEGORIES);

    $admin->postJson(CATEGORIES.'/reorder', [
        'parent_id' => $tree['dairy']->id, 'category_ids' => [$tree['eggs']->id, $tree['milk']->id], 'version' => $list->json('data.0.children_version'),
    ])->assertOk()->assertJsonPath('data.*.name', ['Dairy', 'Eggs', 'Milk', 'Toned milk', 'Snacks']);
    $admin->postJson(CATEGORIES.'/reorder', [
        'parent_id' => null, 'category_ids' => [$tree['snacks']->id, $tree['dairy']->id], 'version' => $list->json('meta.main_version'),
    ])->assertOk()->assertJsonPath('data.*.name', ['Snacks', 'Dairy', 'Eggs', 'Milk', 'Toned milk']);

    // An edit form that is open meanwhile stays valid.
    expect($tree['milk']->refresh()->version)->toBe(1)
        ->and(AuditEntry::query()->where('subject_id', 'main')->sole()->changes)
        ->toEqual(['order' => ['from' => ['Dairy', 'Snacks'], 'to' => ['Snacks', 'Dairy']]]);
});

it('refuses an order that started from an older picture or is not the whole branch', function (): void {
    $tree = dairyTree();
    $admin = catalogStaff();
    $version = $admin->getJson(CATEGORIES)->json('data.0.children_version');
    $send = fn (array $ids, string $version) => $admin->postJson(CATEGORIES.'/reorder', ['parent_id' => $tree['dairy']->id, 'category_ids' => $ids, 'version' => $version]);
    [$milk, $eggs, $snacks] = [$tree['milk']->id, $tree['eggs']->id, $tree['snacks']->id];

    $send([$eggs], $version)->assertConflict()->assertJsonPath('code', 'CATEGORY_ORDER_CONFLICT');
    $send([$eggs, $snacks], $version)->assertConflict();
    expect(catalogErrors($send([$eggs, $eggs], $version)))->not->toBe([]);

    $send([$eggs, $milk], $version)->assertOk();
    $send([$milk, $eggs], $version)->assertConflict()->assertJsonPath('code', 'CATEGORY_ORDER_CONFLICT');
    expect($tree['eggs']->refresh()->position)->toBe(1);
});

it('runs every change under one lock', function (): void {
    app(CatalogTransaction::class)->run(function (): void {
        expect((int) DB::scalar("select count(*) from pg_locks where locktype = 'advisory' and pid = pg_backend_pid()"))->toBe(1);
    });
});

it('knows which main categories are food: all but medicines, unless staff say otherwise (KAN-369)', function (): void {
    $admin = catalogStaff();
    $body = fn (string $name, array $extra = []): array => ['name' => $name, 'slug' => strtolower($name), 'parent_id' => null, 'product_group' => 'grocery', 'status' => 'active', ...$extra];
    $path = '/admin/v1/catalog/categories';

    $snacks = $admin->postJson($path, $body('Snacks'))->assertCreated()->assertJsonPath('data.food', true)->json('data.id');
    $admin->postJson($path, $body('Medicines', ['product_group' => 'basic_medicines']))->assertCreated()->assertJsonPath('data.food', false);
    $home = $admin->postJson($path, $body('Cleaning', ['food' => false]))->assertCreated()->assertJsonPath('data.food', false)->json('data.id');
    // Below, it follows the main category.
    $mops = $admin->postJson($path, ['name' => 'Mops', 'slug' => 'mops', 'parent_id' => $home, 'status' => 'active'])->assertCreated()->assertJsonPath('data.food', false)->json('data.id');
    $admin->patchJson("{$path}/{$mops}", ['name' => 'Mops', 'parent_id' => $snacks, 'status' => 'active', 'version' => 1])->assertOk()->assertJsonPath('data.food', true);
    // Not sent = keep it.
    $admin->patchJson("{$path}/{$home}", [...array_diff_key($body('Cleaning'), ['slug' => 1]), 'name' => 'Home', 'version' => 1])->assertOk()->assertJsonPath('data.food', false);

    expect(catalogErrors($admin->postJson($path, $body('Pills', ['product_group' => 'basic_medicines', 'food' => true]))))->toBe(['food' => 'Medicines are not food.'])
        ->and(catalogErrors($admin->postJson($path, ['name' => 'Chips', 'slug' => 'chips', 'parent_id' => $snacks, 'status' => 'active', 'food' => true])))
        ->toBe(['food' => 'Only a main category says if it is food. Sub-categories follow it.']);
});

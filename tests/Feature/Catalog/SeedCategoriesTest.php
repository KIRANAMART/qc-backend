<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Enums\CatalogStatus;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Partners\Contracts\ProductGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-380 (CAT-I1): php artisan catalog:seed-categories, the starter category tree.
 */

require_once __DIR__.'/../../Support/catalog.php';

uses(RefreshDatabase::class);

function seedCategories(): void
{
    test()->artisan('catalog:seed-categories')->assertSuccessful();
}

function starterCategory(string $slug): Category
{
    return Category::query()->where('slug', $slug)->firstOrFail();
}

it('adds a tree with every product group that customers see at once', function (): void {
    // An empty tree in the cache: the command has to clear it.
    $this->getJson('/customer/v1/catalog/categories')->assertOk()->assertExactJson(['data' => []]);

    $this->artisan('catalog:seed-categories')->expectsOutputToContain('Added 75 categories, 0 were already there.')->assertSuccessful();

    $mains = Category::query()->whereNull('parent_id')->orderBy('position')->get();
    expect($mains->pluck('position')->all())->toBe(range(1, 11))
        ->and($mains->pluck('product_group')->unique()->count())->toBe(count(ProductGroup::cases()))
        ->and($mains->reject(fn (Category $main): bool => $main->food === true)->pluck('slug')->values()->all())->toBe(['home-and-cleaning', 'basic-medicines'])
        // One web address each. Two equal ones would silently become one category.
        ->and(Category::query()->count())->toBe(75);

    $shop = $this->getJson('/customer/v1/catalog/categories')->assertOk();
    expect($shop->json('data.*.name'))->toBe($mains->pluck('name')->all())
        ->and($shop->json('data.1.children.0.slug'))->toBe('milk')
        ->and($shop->json('data.1.children.0.children.*.slug'))->toBe(['toned-milk', 'full-cream-milk', 'cow-milk']);
});

it('makes categories that staff can save in the portal', function (): void {
    seedCategories();
    $admin = catalogStaff();

    foreach (Category::query()->get() as $category) {
        expect($category->slug)->toMatch('/^[a-z0-9]+(-[a-z0-9]+)*$/');
        $admin->patchJson("/admin/v1/catalog/categories/{$category->id}", [
            'name' => $category->name, 'parent_id' => $category->parent_id, 'product_group' => $category->product_group?->value,
            'food' => $category->food, 'status' => 'hidden', 'version' => $category->version,
        ])->assertOk();
    }
});

it('writes an audit entry per category, done by the system', function (): void {
    seedCategories();

    $entries = AuditEntry::query()->where('action', 'category.created')->get();
    expect($entries)->toHaveCount(75)->and($entries->whereNotNull('actor_id'))->toBeEmpty();
});

it('changes nothing when it runs again', function (): void {
    seedCategories();
    $before = Category::query()->orderBy('id')->get()->toArray();
    $entries = AuditEntry::query()->count();

    $this->artisan('catalog:seed-categories')->expectsOutputToContain('Added 0 categories, 75 were already there.')->assertSuccessful();

    expect(Category::query()->orderBy('id')->get()->toArray())->toBe($before)->and(AuditEntry::query()->count())->toBe($entries);
});

it('leaves what staff renamed, moved, hid or deleted', function (): void {
    seedCategories();
    starterCategory('milk')->update(['name' => 'Fresh milk']);
    starterCategory('eggs')->update(['parent_id' => starterCategory('milk-and-dairy')->id]);
    starterCategory('frozen-food')->update(['status' => CatalogStatus::Hidden]);
    $rice = starterCategory('rice');
    Category::query()->where('parent_id', $rice->id)->delete();
    $rice->delete();
    starterCategory('paneer')->forceDelete();

    $this->artisan('catalog:seed-categories')
        ->expectsOutputToContain('Left out Rice and everything below it: Staff deleted it.')
        ->expectsOutputToContain('Added 1 categories, 71 were already there.')
        ->assertSuccessful();

    expect(starterCategory('milk')->name)->toBe('Fresh milk')
        ->and(starterCategory('eggs')->parent_id)->toBe(starterCategory('milk-and-dairy')->id)
        ->and(starterCategory('frozen-food')->status)->toBe(CatalogStatus::Hidden)
        ->and(Category::query()->whereIn('slug', ['rice', 'basmati-rice'])->exists())->toBeFalse()
        ->and(starterCategory('paneer')->parent_id)->toBe(starterCategory('milk-and-dairy')->id);
});

it('uses categories that staff added by hand', function (): void {
    $snacks = Category::factory()->create(['name' => 'Snacks and Biscuits', 'slug' => 'snacks', 'position' => 1]);

    seedCategories();

    expect(Category::query()->where('slug', 'snacks-and-biscuits')->exists())->toBeFalse()
        ->and(starterCategory('namkeen')->parent_id)->toBe($snacks->id)
        ->and(starterCategory('fruits-and-vegetables')->position)->toBe(2);
});

it('says what it could not add and goes on', function (): void {
    $dairy = Category::factory()->create(['name' => 'Milk and dairy', 'slug' => 'milk-and-dairy', 'product_group' => ProductGroup::Dairy]);
    $milk = Category::factory()->below($dairy)->create(['name' => 'Milk', 'slug' => 'milk']);
    catalogProducts([$milk->id => 4]);

    $this->artisan('catalog:seed-categories')
        ->expectsOutputToContain('Left out Toned milk and everything below it: Milk holds products itself.')
        ->expectsOutputToContain('Added 70 categories, 2 were already there.')
        ->assertSuccessful();

    expect(starterCategory('curd-and-yogurt')->parent_id)->toBe($dairy->id);
});

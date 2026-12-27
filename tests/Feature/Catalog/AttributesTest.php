<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Identity\Domain\Models\AuditEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-403 (CAT-B1.2): attributes under /admin/v1/catalog/attributes.
 */

require_once __DIR__.'/../../Support/catalog.php';

uses(RefreshDatabase::class);

const ATTRIBUTES = '/admin/v1/catalog/attributes';

function attributeBody(array $overrides = []): array
{
    return [
        'name' => 'Flavour', 'type' => 'choice', 'belongs_to' => 'pack_size', 'used_in' => 'all_categories', 'category_ids' => [],
        'required' => false, 'status' => 'active', 'values' => [['label' => 'Vanilla'], ['label' => 'Mango']], ...$overrides,
    ];
}

/** The edit panel of a saved attribute, plus the changes. */
function attributeEdit(Attribute $attribute, array $overrides = []): array
{
    $attribute->refresh()->load('values');

    return attributeBody([
        'name' => $attribute->name, 'type' => $attribute->type->value, 'belongs_to' => $attribute->belongs_to->value,
        'values' => $attribute->values->map(fn ($value): array => ['id' => $value->id, 'label' => $value->label])->all(),
        'version' => $attribute->version, ...$overrides,
    ]);
}

it('has the five built in attributes first, then your own A to Z', function (): void {
    Attribute::factory()->create(['name' => 'Organic']);
    Attribute::factory()->create(['name' => 'flavour']);
    $admin = catalogStaff();
    $list = $admin->getJson(ATTRIBUTES)->assertOk();

    expect($list->json('data.*.code'))->toBe(['pack_size', 'food_type', 'storage', 'shelf_life', 'country_of_origin', 'flavour', 'organic'])
        ->and($list->json('data.0.type'))->toBe('measure')
        ->and($list->json('data.0.values.*.code'))->toBe(['g', 'kg', 'ml', 'l', 'piece', 'pack'])
        ->and($list->json('data.1.values.*.label'))->toBe(['Veg', 'Non-veg'])
        ->and($list->json('data.1.used_in'))->toBe('food_only')
        ->and($list->json('data.3'))->toMatchArray(['unit' => 'days', 'min_value' => 1, 'max_value' => 1825])
        ->and($list->json('data.4.values.0'))->toMatchArray(['code' => 'in', 'label' => 'India'])
        ->and($admin->getJson(ATTRIBUTES.'?kind=own')->json('data.*.name'))->toBe(['flavour', 'Organic'])
        ->and($admin->getJson(ATTRIBUTES.'?kind=built_in&search=ST')->json('data.*.name'))->toBe(['Storage']);
});

it('only shows built in attributes, never changes them', function (): void {
    $storage = Attribute::query()->where('code', 'storage')->sole();
    $admin = catalogStaff();

    $admin->getJson(ATTRIBUTES."/{$storage->id}")->assertOk()->assertJsonPath('data.built_in', true);
    $admin->patchJson(ATTRIBUTES."/{$storage->id}", [])->assertConflict()->assertJsonPath('code', 'ATTRIBUTE_BUILT_IN');
    $admin->deleteJson(ATTRIBUTES."/{$storage->id}")->assertConflict()->assertJsonPath('code', 'ATTRIBUTE_BUILT_IN');
    expect($storage->refresh()->values)->toHaveCount(3);
});

it('creates a choice for some main categories with a fixed code', function (): void {
    [$dairy, $drinks] = [Category::factory()->create(['name' => 'Dairy']), Category::factory()->create(['name' => 'Drinks'])];

    $response = catalogStaff()->postJson(ATTRIBUTES, attributeBody([
        'name' => ' Pack  colour ', 'used_in' => 'main_categories', 'category_ids' => [$drinks->id, $dairy->id],
        'values' => [['label' => ' Red '], ['label' => 'Blue']],
    ]))->assertCreated();

    expect($response->json('data'))->toMatchArray(['name' => 'Pack colour', 'code' => 'pack_colour', 'built_in' => false, 'products' => 0, 'version' => 1])
        ->and($response->json('data.categories.*.name'))->toBe(['Dairy', 'Drinks'])
        ->and($response->json('data.values.*.label'))->toBe(['Red', 'Blue'])
        ->and(AuditEntry::query()->where('action', 'attribute.created')->sole()->changes['values'])->toEqual(['from' => null, 'to' => ['Red', 'Blue']]);
});

it('checks every field', function (array $overrides, string $field, string $message): void {
    expect(catalogErrors(catalogStaff()->postJson(ATTRIBUTES, attributeBody($overrides))))->toBe([$field => $message])
        ->and(Attribute::query()->count())->toBe(5);
})->with([
    'short name' => [['name' => 'F'], 'name', 'Enter 2 to 40 letters.'],
    'name of a built in one' => [['name' => 'STORAGE'], 'name', 'There is already an attribute called Storage.'],
    'measure is built in only' => [['type' => 'measure'], 'type', 'Pick the kind of answer.'],
    'food only is built in only' => [['used_in' => 'food_only'], 'used_in', 'Pick all categories or some main categories.'],
    'no category' => [['used_in' => 'main_categories'], 'category_ids', 'Pick at least one category.'],
    'unknown category' => [['used_in' => 'main_categories', 'category_ids' => ['01kcxnkn0wn000000000000000']], 'category_ids', 'Pick main categories that still exist.'],
    'one value' => [['values' => [['label' => 'Vanilla']]], 'values', 'Enter 2 to 100 values.'],
    'value twice' => [['values' => [['label' => 'Vanilla'], ['label' => 'vanilla']]], 'values.1.label', 'vanilla is there twice.'],
    'empty value' => [['values' => [['label' => 'Vanilla'], ['label' => '  ']]], 'values.1.label', 'Enter 1 to 40 letters.'],
    'values on a number' => [['type' => 'number'], 'values', 'Only a choice has values.'],
    'someone else\'s value' => [['values' => [['label' => 'Red'], ['id' => '01kcxnkn0wn000000000000000', 'label' => 'Blue']]], 'values', 'A value does not belong to this attribute. Reload it and try again.'],
]);

it('refuses categories that are not on level 1, and categories next to "all categories"', function (): void {
    $main = Category::factory()->create();
    $below = Category::factory()->below($main)->create();
    $admin = catalogStaff();

    expect(catalogErrors($admin->postJson(ATTRIBUTES, attributeBody(['used_in' => 'main_categories', 'category_ids' => [$below->id]]))))->toHaveKey('category_ids')
        ->and(catalogErrors($admin->postJson(ATTRIBUTES, attributeBody(['category_ids' => [$main->id]]))))->toHaveKey('category_ids');
});

it('renames, swaps, adds, sorts and removes values', function (): void {
    $attribute = Attribute::factory()->choice('Vanilla', 'Mango', 'Lemon')->create(['name' => 'Flavour', 'belongs_to' => 'pack_size']);
    [$vanilla, $mango, $lemon] = $attribute->values()->get()->all();
    catalogProducts([$vanilla->id => 31, $attribute->id => 31]);
    $admin = catalogStaff();
    $path = ATTRIBUTES."/{$attribute->id}";

    $response = $admin->patchJson($path, attributeEdit($attribute, ['values' => [
        ['label' => 'Coffee'], ['id' => $mango->id, 'label' => 'Vanilla'], ['id' => $vanilla->id, 'label' => 'Mango'],
    ]]))->assertOk()->assertJsonPath('data.products', 31)->assertJsonPath('data.version', 2);
    expect($response->json('data.values.*.label'))->toBe(['Coffee', 'Vanilla', 'Mango'])
        ->and($response->json('data.values.2'))->toMatchArray(['id' => $vanilla->id, 'products' => 31])
        ->and($lemon->fresh())->toBeNull();

    // A used value stays, and nothing of the refused save is kept.
    $admin->patchJson($path, attributeEdit($attribute, ['name' => 'Taste', 'values' => [['label' => 'Red'], ['label' => 'Blue']]]))
        ->assertConflict()->assertJsonPath('code', 'ATTRIBUTE_VALUE_IN_USE')->assertJsonPath('values', ['Mango']);
    expect($attribute->refresh()->name)->toBe('Flavour')->and($attribute->values()->count())->toBe(3);
});

it('never changes the kind of answer, who it belongs to or the code', function (): void {
    $attribute = Attribute::factory()->choice('Yes', 'No')->create(['name' => 'Organic']);
    $admin = catalogStaff();
    $path = ATTRIBUTES."/{$attribute->id}";

    expect(array_keys(catalogErrors($admin->patchJson($path, attributeEdit($attribute, ['type' => 'text', 'belongs_to' => 'pack_size'])))))
        ->toEqualCanonicalizing(['type', 'belongs_to']);
    $admin->patchJson($path, attributeEdit($attribute, ['name' => 'Bio', 'required' => true, 'status' => 'hidden']))->assertOk()
        ->assertJsonPath('data.code', 'organic')->assertJsonPath('data.required', true)->assertJsonPath('data.status', 'hidden');
    $admin->patchJson($path, attributeEdit($attribute, ['name' => 'Bio 2', 'version' => 1]))->assertConflict()->assertJsonPath('code', 'ATTRIBUTE_VERSION_CONFLICT');

    // Nothing changed: no new version.
    $admin->patchJson($path, attributeEdit($attribute))->assertOk()->assertJsonPath('data.version', 3);
    $admin->patchJson($path, attributeEdit($attribute))->assertOk()->assertJsonPath('data.version', 3);
});

it('deletes an own attribute without products and never reuses its code', function (): void {
    $category = Category::factory()->create();
    $attribute = Attribute::factory()->create(['name' => 'Fragrance', 'used_in' => 'main_categories']);
    $attribute->categories()->attach($category->id);
    $admin = catalogStaff();

    catalogProducts([$attribute->id => 3]);
    $admin->deleteJson(ATTRIBUTES."/{$attribute->id}")->assertConflict()->assertJsonPath('code', 'ATTRIBUTE_IN_USE')->assertJsonPath('products', 3);
    catalogProducts([]);
    $admin->deleteJson(ATTRIBUTES."/{$attribute->id}")->assertNoContent();

    $admin->postJson(ATTRIBUTES, attributeBody(['name' => 'Fragrance']))->assertCreated()->assertJsonPath('data.code', 'fragrance_2');
    // The category is free to go.
    $admin->deleteJson("/admin/v1/catalog/categories/{$category->id}")->assertNoContent();
});

it('allows 30 own attributes', function (): void {
    Attribute::factory()->count(30)->create();

    catalogStaff()->postJson(ATTRIBUTES, attributeBody())->assertConflict()->assertJsonPath('code', 'ATTRIBUTE_LIMIT_REACHED');
});

<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Catalog\Domain\Models\TaxClass;
use App\Modules\Identity\Domain\Models\AuditEntry;
use Database\Factories\ProductFactory;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-404 (CAT-B2.1): products with pack sizes under /admin/v1/catalog/products.
 */

require_once __DIR__.'/../../Support/catalog.php';
require_once __DIR__.'/../../Support/products.php';

uses(RefreshDatabase::class);

it('needs a signed-in staff member with the permission, and all cities for changes', function (): void {
    $product = Product::factory()->create();
    $one = PRODUCTS."/{$product->id}";
    $reads = [['GET', PRODUCTS], ['GET', $one]];
    $changes = [['POST', PRODUCTS], ['PATCH', $one], ['POST', "{$one}/activate"], ['POST', "{$one}/hide"], ['DELETE', $one]];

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

it('creates a draft from a name and a category and says what is missing', function (): void {
    $product = catalogStaff('admin', ['name' => 'Priya Nair'])->postJson(PRODUCTS, draftBody())->assertCreated()
        ->assertJsonPath('data.status', 'draft')->assertJsonPath('data.hidden_because', 'draft')->assertJsonPath('data.created_by', 'Priya Nair')
        ->assertJsonPath('data.category.path', ['All Milk', 'Milk'])->assertJsonPath('data.category.food', true)->json('data');

    expect($product['number'])->toMatch('/\APR-\d{6}\z/')
        ->and(array_column($product['missing'], 'field'))->toBe(['brand_id', 'pack_sizes', 'images', 'attributes.food_type', 'attributes.storage',
            'attributes.shelf_life', 'attributes.country_of_origin', 'tax_class_id', 'label.maker', 'label.care', 'label.fssai', 'label.ingredients']);
});

it('creates an active product with everything in one go', function (): void {
    $brand = Brand::factory()->create(['name' => 'Test Dairy']);
    $image = Image::factory()->create();
    $product = catalogStaff()->postJson(PRODUCTS, activeBody([
        'brand_id' => $brand->id,
        'pack_sizes' => [packSize(['barcode' => '8901262010016']), packSize(['size' => 1.5, 'unit' => 'l', 'mrp_paise' => 8000, 'sku' => 'tm-15l'])],
        'images' => [['image_id' => $image->id, 'pack_size_index' => 1]],
    ]))->assertCreated()->assertJsonPath('data.missing', [])->assertJsonPath('data.hidden_because', null)->json('data');
    $number = $product['number'];

    expect($product['brand'])->toBe(['id' => $brand->id, 'name' => 'Test Dairy'])
        ->and(array_column($product['pack_sizes'], 'label'))->toBe(['500 ml', '1.5 l'])
        ->and(array_column($product['pack_sizes'], 'sku'))->toBe(["{$number}-1", 'TM-15L'])
        ->and(array_column($product['attributes'], 'display', 'code'))->toBe(['food_type' => 'Veg', 'storage' => 'Chilled', 'shelf_life' => '2 days', 'country_of_origin' => 'India'])
        ->and($product['images'][0]['pack_size_id'])->toBe($product['pack_sizes'][1]['id'])
        ->and($product['images'][0]['image']['alt_text'])->toBe('Toned milk, 1.5 l')
        ->and(productEvents('created'))->toEqual([[
            'product_id' => $product['id'], 'number' => $number, 'version' => 1, 'status' => 'active', 'category_id' => $product['category']['id'],
            'brand_id' => $brand->id, 'tax_class_id' => $product['tax_class']['id'],
            'pack_sizes' => array_map(fn (array $size): array => ['id' => $size['id'], 'sku' => $size['sku'], 'mrp_paise' => $size['mrp_paise'], 'status' => 'active'], $product['pack_sizes']),
        ]])
        ->and(productEvents('updated'))->toBe([])
        ->and(AuditEntry::query()->where('action', 'product.created')->sole()->subject_id)->toBe($product['id']);

    // By id and by number.
    catalogStaff()->getJson(PRODUCTS.'/'.strtolower($number))->assertOk()->assertJsonPath('data.id', $product['id']);
});

it('saves nothing when an active product misses something', function (): void {
    $body = activeBody(['tax_class_id' => null, 'images' => [], 'pack_sizes' => [packSize(['mrp_paise' => null])], 'attributes' => [answer('food_type', 'veg')]]);

    expect(catalogErrors(catalogStaff()->postJson(PRODUCTS, $body)))->toEqualCanonicalizing([
        'pack_sizes.0.mrp_paise' => 'Enter the MRP.', 'images' => 'Add at least one image.', 'attributes.storage' => 'Fill in Storage.',
        'attributes.shelf_life' => 'Fill in Shelf life.', 'attributes.country_of_origin' => 'Fill in Country of origin.', 'tax_class_id' => 'Pick a tax class.',
    ])->and(Product::query()->count())->toBe(0)->and(ProductVariant::query()->count())->toBe(0)->and(productEvents('created'))->toBe([]);
});

it('keeps SKUs unique, also behind small letters, and names the product that has it', function (): void {
    $other = Product::factory()->create(['name' => 'Curd']);
    $admin = catalogStaff();
    $body = fn (string ...$skus): array => draftBody(['pack_sizes' => array_map(fn (string $sku, int $index): array => packSize(['size' => 100 + $index, 'sku' => $sku]), $skus, array_keys($skus))]);

    $response = $admin->postJson(PRODUCTS, $body('NEW-1', strtolower($other->variants[0]->sku)));
    expect(catalogErrors($response))->toBe(['pack_sizes.1.sku' => 'Used by Curd, 500 g.'])
        ->and($response->json('duplicates'))->toBe([['field' => 'pack_sizes.1.sku', 'product_id' => $other->id, 'number' => $other->displayNumber(), 'name' => 'Curd']])
        ->and(catalogErrors($admin->postJson(PRODUCTS, $body('SAME-1', 'same-1'))))->toBe(['pack_sizes.1.sku' => 'Already used by 100 ml above.']);
});

it('keeps barcodes unique in every length they are written in', function (): void {
    $other = Product::factory()->create(['name' => 'Curd']);
    $other->variants[0]->update(['barcode' => '012345678905']);
    $admin = catalogStaff();
    $body = fn (string ...$codes): array => draftBody(['pack_sizes' => array_map(fn (string $code, int $index): array => packSize(['size' => 100 + $index, 'barcode' => $code]), $codes, array_keys($codes))]);

    foreach (['012345678905', '0012345678905', '00012345678905', '0 12345 67890 5'] as $code) {
        expect(catalogErrors($admin->postJson(PRODUCTS, $body($code))))->toBe(['pack_sizes.0.barcode' => 'Used by Curd, 500 g.']);
    }
    expect(catalogErrors($admin->postJson(PRODUCTS, $body('8901262010016', '08901262010016'))))->toBe(['pack_sizes.1.barcode' => 'Already used by 100 ml above.'])
        ->and(catalogErrors($admin->postJson(PRODUCTS, $body('8901262010017'))))->toBe(['pack_sizes.0.barcode' => 'The last digit does not fit. Check the number again.'])
        ->and(catalogErrors($admin->postJson(PRODUCTS, $body('12345'))))->toBe(['pack_sizes.0.barcode' => 'Enter the 8, 12, 13 or 14 digits under the barcode.']);
});

it('has unique indexes behind the checks', function (array $fields): void {
    $product = Product::factory()->create();
    ProductFactory::addPackSize($product, ['sku' => 'SKU-1', 'barcode' => '012345678905']);

    expect(fn () => ProductFactory::addPackSize(Product::factory()->create(), $fields))->toThrow(UniqueConstraintViolationException::class);
})->with([[['sku' => 'SKU-1']], [['barcode' => '0012345678905']]]);

it('gives name, SKU and barcode back when a draft is deleted', function (): void {
    $admin = catalogStaff();
    $body = draftBody(['pack_sizes' => [packSize(['sku' => 'TM-500', 'barcode' => '8901262010016'])], 'images' => [['image_id' => Image::factory()->create()->id]]]);
    $first = $admin->postJson(PRODUCTS, $body)->assertCreated()->json('data');

    $admin->deleteJson(PRODUCTS."/{$first['id']}")->assertNoContent();
    $admin->getJson(PRODUCTS."/{$first['id']}")->assertNotFound();
    $second = $admin->postJson(PRODUCTS, $body)->assertCreated()->json('data');

    expect($second['number'])->not->toBe($first['number'])
        ->and(AuditEntry::query()->where('action', 'product.deleted')->sole()->subject_id)->toBe($first['id']);
    $sold = Product::factory()->create();
    $admin->deleteJson(PRODUCTS."/{$sold->id}")->assertConflict()->assertJsonPath('code', 'PRODUCT_NOT_DRAFT');
});

it('keeps a name unique per brand, also for products without a brand', function (): void {
    $amul = Brand::factory()->create(['name' => 'Amul']);
    $taken = Product::factory()->create(['name' => 'Toned Milk', 'brand_id' => $amul->id]);
    $admin = catalogStaff();

    $response = $admin->postJson(PRODUCTS, draftBody(['brand_id' => $amul->id]));
    expect(catalogErrors($response))->toBe(['name' => 'Amul already has a product with this name.'])->and($response->json('duplicates.0.number'))->toBe($taken->displayNumber());
    $admin->postJson(PRODUCTS, draftBody())->assertCreated();
    expect(catalogErrors($admin->postJson(PRODUCTS, draftBody(['unbranded' => true]))))->toBe(['name' => 'There is already a product with this name and no brand.']);
});

it('sees 0.5 l as 500 ml, unless another answer differs', function (): void {
    $flavour = Attribute::factory()->create(['name' => 'Flavour', 'code' => 'flavour', 'type' => 'text', 'belongs_to' => 'pack_size', 'used_in' => 'all_categories']);
    $admin = catalogStaff();
    $half = ['size' => 0.5, 'unit' => 'l'];
    $mango = ['attributes' => [['attribute_id' => $flavour->id, 'value' => 'Mango']]];

    expect(catalogErrors($admin->postJson(PRODUCTS, draftBody(['pack_sizes' => [packSize(), packSize($half)]]))))->toBe(['pack_sizes.1.size' => 'Same as 500 ml.']);
    $admin->postJson(PRODUCTS, draftBody(['pack_sizes' => [packSize(), packSize([...$half, ...$mango])]]))->assertCreated()
        ->assertJsonPath('data.pack_sizes.1.attributes.0.display', 'Mango');
});

it('checks each field', function (array $overrides, string $field, string $message): void {
    expect(catalogErrors(catalogStaff()->postJson(PRODUCTS, draftBody($overrides))))->toBe([$field => $message]);
})->with([
    'short name' => [['name' => 'K'], 'name', 'Enter 2 to 120 letters.'],
    'hidden from the start' => [['status' => 'hidden'], 'status', 'A draft is not on sale yet. Pick Draft or Active.'],
    'size zero' => [fn (): array => ['pack_sizes' => [packSize(['size' => 0])]], 'pack_sizes.0.size', 'Enter a size above 0, with up to 3 decimals.'],
    'size too exact' => [fn (): array => ['pack_sizes' => [packSize(['size' => 0.1234])]], 'pack_sizes.0.size', 'Enter a size above 0, with up to 3 decimals.'],
    'price zero' => [fn (): array => ['pack_sizes' => [packSize(['mrp_paise' => 0])]], 'pack_sizes.0.mrp_paise', 'Enter a price from 0.01 to 99,999.99.'],
    'strange SKU' => [fn (): array => ['pack_sizes' => [packSize(['sku' => 'MILK_1'])]], 'pack_sizes.0.sku', 'Use capital letters, numbers and hyphens, 3 to 32.'],
    'someone else\'s pack size' => [fn (): array => ['pack_sizes' => [packSize(['id' => '01kcxnkn0wn000000000000000'])]], 'pack_sizes', 'A pack size does not belong to this product. Reload it and try again.'],
    'loose with a label' => [['sold_as' => 'loose', 'label' => ['maker' => 'Me']], 'label', 'Loose items have no label details.'],
    'loose with a barcode' => [fn (): array => ['sold_as' => 'loose', 'pack_sizes' => [packSize(['barcode' => '8901262010016'])]], 'pack_sizes.0.barcode', 'Loose items have no barcode.'],
    'prescription tick on milk' => [['no_prescription_needed' => true], 'no_prescription_needed', 'Only for medicines.'],
    'FSSAI too short' => [['label' => ['fssai' => '123']], 'label.fssai', 'The FSSAI number has 14 digits.'],
    'wrong choice' => [fn (): array => ['attributes' => [answer('storage', 'warm')]], 'attributes.storage', 'Pick a value of Storage.'],
    'shelf life zero' => [fn (): array => ['attributes' => [answer('shelf_life', 0)]], 'attributes.shelf_life', 'Enter a whole number from 1 to 1825.'],
    'pack size as answer' => [fn (): array => ['attributes' => [answer('pack_size', 'ml')]], 'attributes.0.attribute_id', 'This is not asked in the category. Reload the form and try again.'],
    'unknown image' => [['images' => [['image_id' => '01kcxnkn0wn000000000000000']]], 'images.0.image_id', 'This image is not in the library any more. Remove it.'],
    'small image' => [fn (): array => ['images' => [['image_id' => Image::factory()->create(['file_name' => 'a.jpg', 'width' => 700])->id]]], 'images.0.image_id', 'a.jpg is too small. Use at least 800 x 800 px.'],
    'broken image' => [fn (): array => ['images' => [['image_id' => Image::factory()->failed()->create(['file_name' => 'a.jpg'])->id]]], 'images.0.image_id', 'a.jpg could not be read. Replace or remove it.'],
    'main category' => [fn (): array => ['category_id' => Category::factory()->create()->id], 'category_id', 'Pick a category at the end of a branch, on level 2 or 3.'],
    'category with others below' => [function (): array {
        Category::factory()->below($parent = shelf())->create();

        return ['category_id' => $parent->id];
    }, 'category_id', 'Pick a category at the end of a branch, on level 2 or 3.'],
    'hidden brand' => [fn (): array => ['brand_id' => Brand::factory()->create(['name' => 'Old', 'status' => 'hidden'])->id], 'brand_id', 'Old is hidden. Show the brand first or pick another one.'],
    'brand and no brand' => [fn (): array => ['brand_id' => Brand::factory()->create()->id, 'unbranded' => true], 'unbranded', 'Pick a brand or "No brand", not both.'],
]);

it('updates the whole form, with one audit entry and one event that name what changed', function (): void {
    $admin = catalogStaff('admin', ['name' => 'Ravi Kumar']);
    $saved = $admin->postJson(PRODUCTS, activeBody())->assertCreated()->json('data');
    $path = PRODUCTS."/{$saved['id']}";

    // Nothing changed: no new version, no event.
    $admin->patchJson($path, formOf($saved))->assertOk()->assertJsonPath('data.version', 1);
    expect(productEvents('updated'))->toBe([]);

    $form = formOf($saved, ['name' => 'Toned milk 3%']);
    $form['pack_sizes'][0]['mrp_paise'] = 3000;
    $form['pack_sizes'][] = packSize(['size' => 1, 'unit' => 'l', 'mrp_paise' => 5400]);
    $updated = $admin->patchJson($path, $form)->assertOk()->assertJsonPath('data.version', 2)->json('data');

    expect($updated['pack_sizes'][0]['id'])->toBe($saved['pack_sizes'][0]['id'])
        ->and($updated['pack_sizes'][1]['sku'])->toBe("{$saved['number']}-2")
        ->and(productEvents('updated'))->toHaveCount(1)
        ->and(productEvents('updated')[0])->toMatchArray(['version' => 2, 'changed' => ['name', 'pack_sizes']])
        ->and(AuditEntry::query()->where('action', 'product.updated')->sole()->changes['name'])->toEqual(['from' => 'Toned milk', 'to' => 'Toned milk 3%']);

    $admin->patchJson($path, $form)->assertConflict()->assertJsonPath('code', 'PRODUCT_VERSION_CONFLICT')->assertJsonPath('changed_by', 'Ravi Kumar');
    // A forgotten field never empties something.
    expect(catalogErrors($admin->patchJson($path, array_diff_key(formOf($updated), ['images' => 1, 'label' => 1]))))->toHaveKeys(['images', 'label']);
});

it('keeps saved pack sizes, their SKUs and packed or loose', function (): void {
    $admin = catalogStaff();
    $saved = $admin->postJson(PRODUCTS, draftBody(['pack_sizes' => [packSize(), packSize(['size' => 1, 'unit' => 'l'])]]))->assertCreated()->json('data');
    $path = PRODUCTS."/{$saved['id']}";
    $form = formOf($saved);

    expect(catalogErrors($admin->patchJson($path, [...$form, 'pack_sizes' => [$form['pack_sizes'][0]]])))->toBe(['pack_sizes' => 'A saved pack size can\'t be removed. Hide it instead.'])
        ->and(catalogErrors($admin->patchJson($path, [...$form, 'pack_sizes' => [[...$form['pack_sizes'][0], 'sku' => 'OTHER'], $form['pack_sizes'][1]]])))
        ->toBe(['pack_sizes.0.sku' => 'The SKU can\'t change, shelf labels use it.'])
        ->and(catalogErrors($admin->patchJson($path, [...$form, 'sold_as' => 'loose', 'label' => null])))->toBe(['sold_as' => 'Packed or loose can\'t change after the product was created.']);

    // Two sizes swap their place and barcode.
    [$first, $second] = $form['pack_sizes'];
    $admin->patchJson($path, [...$form, 'pack_sizes' => [[...$first, 'barcode' => '8901262010016'], [...$second, 'barcode' => '96385074']]])->assertOk();
    $admin->patchJson($path, [...$form, 'version' => 2, 'pack_sizes' => [[...$second, 'barcode' => '8901262010016'], [...$first, 'barcode' => '96385074', 'status' => 'hidden']]])->assertOk()
        ->assertJsonPath('data.pack_sizes.*.label', ['1 l', '500 ml'])->assertJsonPath('data.pack_sizes.*.barcode', ['8901262010016', '96385074'])
        ->assertJsonPath('data.pack_sizes.1.status', 'hidden');
});

it('puts a draft on sale, hides it and shows it again', function (): void {
    $admin = catalogStaff();
    $draft = $admin->postJson(PRODUCTS, activeBody(['status' => 'draft', 'tax_class_id' => null]))->assertCreated()->json('data');
    $path = PRODUCTS."/{$draft['id']}";

    $admin->postJson("{$path}/hide", ['version' => 1])->assertConflict()->assertJsonPath('code', 'PRODUCT_IS_DRAFT');
    $admin->postJson("{$path}/activate", ['version' => 1])->assertConflict()->assertJsonPath('code', 'PRODUCT_INCOMPLETE')
        ->assertJsonPath('missing', [['field' => 'tax_class_id', 'message' => 'Pick a tax class.']]);
    Product::query()->whereKey($draft['id'])->update(['tax_class_id' => TaxClass::factory()->create()->id]);

    $admin->postJson("{$path}/activate", ['version' => 1])->assertOk()->assertJsonPath('data.status', 'active');
    $admin->postJson("{$path}/hide", ['version' => 1])->assertConflict()->assertJsonPath('code', 'PRODUCT_VERSION_CONFLICT');
    $hidden = $admin->postJson("{$path}/hide", ['version' => 2])->assertOk()->assertJsonPath('data.hidden_because', 'hidden')->json('data');
    expect(catalogErrors($admin->patchJson($path, formOf($hidden, ['status' => 'draft']))))->toHaveKey('status');
    $admin->postJson("{$path}/activate", ['version' => 3])->assertOk()->assertJsonPath('data.status', 'active');

    expect(array_column(productEvents('updated'), 'status'))->toBe(['active', 'hidden', 'active'])
        ->and(productEvents('updated')[0]['changed'])->toBe(['status'])
        ->and(AuditEntry::query()->where('subject_id', $draft['id'])->orderBy('id')->pluck('action')->all())->toBe(['product.created', 'product.activated', 'product.hidden', 'product.activated']);
});

it('asks each kind of product only what it needs', function (): void {
    $admin = catalogStaff();
    $missing = fn (array $overrides): array => array_column($admin->postJson(PRODUCTS, draftBody($overrides))->assertCreated()->json('data.missing'), 'field');
    $always = ['brand_id', 'pack_sizes', 'images'];

    expect($missing(['name' => 'Tomato', 'sold_as' => 'loose']))->toBe([...$always, 'attributes.food_type', 'attributes.storage', 'attributes.shelf_life', 'attributes.country_of_origin', 'tax_class_id'])
        ->and($missing(['name' => 'Floor cleaner', 'category_id' => shelf('Cleaners', 'grocery', food: false)->id]))
        ->toBe([...$always, 'attributes.storage', 'attributes.country_of_origin', 'tax_class_id', 'label.maker', 'label.care'])
        ->and($missing(['name' => 'Cough drops', 'category_id' => shelf('Cough', 'basic_medicines', food: false)->id]))
        ->toBe(['brand_id', 'no_prescription_needed', 'pack_sizes', 'images', 'attributes.storage', 'attributes.country_of_origin', 'tax_class_id', 'label.maker', 'label.care'])
        ->and($missing(['name' => 'Pasta', 'attributes' => [answer('country_of_origin', 'it')]]))->toContain('label.importer');
});

it('remembers who said a medicine needs no prescription', function (): void {
    $cough = shelf('Cough', 'basic_medicines', food: false);
    $draft = catalogStaff('admin', ['name' => 'Asha Rao'])->postJson(PRODUCTS, draftBody(['category_id' => $cough->id, 'no_prescription_needed' => true]))
        ->assertCreated()->assertJsonPath('data.no_prescription_by', 'Asha Rao')->json('data');

    catalogStaff()->patchJson(PRODUCTS."/{$draft['id']}", formOf($draft, ['name' => 'Cough drops']))->assertOk()->assertJsonPath('data.no_prescription_by', 'Asha Rao');
    expect(catalogErrors(catalogStaff()->postJson(PRODUCTS, draftBody(['name' => 'X1', 'category_id' => $cough->id, 'sold_as' => 'loose']))))
        ->toBe(['sold_as' => 'Medicines are only sold in closed packs.']);
});

it('keeps answers that are not asked for a while', function (): void {
    $shape = Attribute::factory()->create(['name' => 'Shape', 'code' => 'shape', 'type' => 'text', 'belongs_to' => 'product', 'used_in' => 'all_categories']);
    $admin = catalogStaff();
    $saved = $admin->postJson(PRODUCTS, draftBody(['attributes' => [['attribute_id' => $shape->id, 'value' => 'Round']]]))->assertCreated()->json('data');
    $path = PRODUCTS."/{$saved['id']}";

    $shape->update(['status' => 'hidden']);
    $admin->patchJson($path, formOf($saved, ['name' => 'Milk', 'attributes' => []]))->assertOk()->assertJsonPath('data.attributes', []);
    $shape->update(['status' => 'active']);
    $form = formOf($admin->getJson($path)->assertJsonPath('data.attributes.0.value', 'Round')->json('data'));
    $admin->patchJson($path, [...$form, 'attributes' => []])->assertOk()->assertJsonPath('data.attributes', []);
});

it('lets an attribute become required without taking products off sale, but asks at the next save', function (): void {
    $shape = Attribute::factory()->create(['name' => 'Shape', 'code' => 'shape', 'type' => 'text', 'belongs_to' => 'product', 'used_in' => 'all_categories']);
    $admin = catalogStaff();
    $saved = $admin->postJson(PRODUCTS, activeBody())->assertCreated()->json('data');
    $admin->getJson("/admin/v1/catalog/attributes/{$shape->id}")->assertJsonPath('data.products', 0)->assertJsonPath('data.products_without_answer', 1);
    $shape->update(['required' => true]);

    $admin->getJson(PRODUCTS."/{$saved['id']}")->assertJsonPath('data.status', 'active')->assertJsonPath('data.missing.0.field', 'attributes.shape');
    expect(catalogErrors($admin->patchJson(PRODUCTS."/{$saved['id']}", formOf($saved, ['name' => 'Milk']))))->toBe(['attributes.shape' => 'Fill in Shape.']);
});

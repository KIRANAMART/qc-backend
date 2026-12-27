<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\TaxClass;
use App\Support\Outbox\OutboxMessage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

const PRODUCTS = '/admin/v1/catalog/products';
const MEDIA = '/admin/v1/catalog/media';

/** An answer to an attribute. $value is the code of a choice, or the value itself. */
function answer(string $attribute, mixed $value): array
{
    $record = Attribute::query()->with('values')->where('code', $attribute)->firstOrFail();

    return ['attribute_id' => $record->id, 'value' => $record->values->firstWhere('code', $value)->id ?? $value];
}

/** A category at the end of a branch: Dairy > Milk. */
function shelf(string $name = 'Milk', string $group = 'dairy', bool $food = true): Category
{
    $main = Category::query()->where('name', "All {$name}")->first()
        ?? Category::factory()->create(['name' => "All {$name}", 'product_group' => $group, 'food' => $food]);

    return Category::query()->where('parent_id', $main->id)->first() ?? Category::factory()->below($main)->create(['name' => $name]);
}

function packSize(array $overrides = []): array
{
    return ['size' => 500, 'unit' => 'ml', 'mrp_paise' => 2800, 'sku' => null, 'barcode' => null, 'status' => 'active', 'attributes' => [], ...$overrides];
}

/** The smallest draft. */
function draftBody(array $overrides = []): array
{
    return ['name' => 'Toned milk', 'category_id' => $overrides['category_id'] ?? shelf()->id, 'sold_as' => 'packed', 'status' => 'draft', ...$overrides];
}

/** The whole form of a packed food, ready to sell. */
function activeBody(array $overrides = []): array
{
    return [
        'name' => 'Toned milk',
        'brand_id' => array_key_exists('brand_id', $overrides) ? null : Brand::factory()->create()->id,
        'unbranded' => false,
        'category_id' => $overrides['category_id'] ?? shelf()->id,
        'tax_class_id' => array_key_exists('tax_class_id', $overrides) ? null : TaxClass::factory()->create()->id,
        'description' => 'Pasteurised.',
        'sold_as' => 'packed',
        'status' => 'active',
        'no_prescription_needed' => false,
        'label' => ['role' => 'manufacturer', 'maker' => 'Test Dairy, 1 Main Road, Pune 411001', 'care' => 'care@dairy.example', 'importer' => null,
            'fssai' => '10012011000123', 'ingredients' => 'Milk. Contains: milk.', 'nutrition' => null],
        'pack_sizes' => [packSize()],
        'attributes' => [answer('food_type', 'veg'), answer('storage', 'chilled'), answer('shelf_life', 2), answer('country_of_origin', 'in')],
        'images' => [['image_id' => Image::factory()->create()->id, 'pack_size_index' => null, 'alt_text' => null]],
        ...$overrides,
    ];
}

/** What the edit form sends back when nobody changed anything. */
function formOf(array $product, array $overrides = []): array
{
    $answers = fn (array $rows): array => array_map(fn (array $row): array => ['attribute_id' => $row['attribute_id'], 'value' => $row['value']], $rows);
    $ids = array_column($product['pack_sizes'], 'id');

    return [
        ...array_intersect_key($product, array_flip(['name', 'unbranded', 'description', 'sold_as', 'status', 'no_prescription_needed', 'label', 'version'])),
        'brand_id' => $product['brand']['id'] ?? null,
        'category_id' => $product['category']['id'],
        'tax_class_id' => $product['tax_class']['id'] ?? null,
        'pack_sizes' => array_map(fn (array $row): array => [
            ...array_intersect_key($row, array_flip(['id', 'size', 'unit', 'mrp_paise', 'sku', 'barcode', 'status'])), 'attributes' => $answers($row['attributes']),
        ], $product['pack_sizes']),
        'attributes' => $answers($product['attributes']),
        'images' => array_map(fn (array $row): array => [
            'image_id' => $row['image']['id'], 'pack_size_index' => $row['pack_size_id'] === null ? null : array_search($row['pack_size_id'], $ids, true), 'alt_text' => $row['image']['alt_text'],
        ], $product['images']),
        ...$overrides,
    ];
}

/** @return list<array<string, mixed>> payloads of the events of this type, oldest first */
function productEvents(string $type): array
{
    return OutboxMessage::query()->where('type', "catalog.product_{$type}.v1")->orderBy('id')->get()->map(fn (OutboxMessage $event): array => $event->payload)->all();
}

/** A real picture file: left half red, right half blue. */
function pictureFile(int $width = 1000, int $height = 1000, string $type = 'jpeg'): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefilledrectangle($image, 0, 0, intdiv($width, 2) - 1, $height - 1, 0xFF0000);
    imagefilledrectangle($image, intdiv($width, 2), 0, $width - 1, $height - 1, 0x0000FF);
    ob_start();
    ('image'.$type)($image);

    return (string) ob_get_clean();
}

/** Asks for a link and sends the file. Returns the id of the upload. */
function sendPicture(TestCase $staff, string $contents, string $usedFor = 'product', string $name = 'milk.jpg'): string
{
    $link = $staff->postJson(MEDIA.'/uploads', ['file_name' => $name, 'content_type' => 'image/jpeg', 'size_bytes' => 1000, 'used_for' => $usedFor])
        ->assertCreated()->assertJsonPath('data.method', 'PUT')->json('data');
    test()->call('PUT', $link['url'], content: $contents)->assertSuccessful();

    return $link['id'];
}

function uploadPicture(TestCase $staff, ?string $contents = null, string $usedFor = 'product', string $name = 'milk.jpg'): TestResponse
{
    return $staff->postJson(MEDIA.'/uploads/'.sendPicture($staff, $contents ?? pictureFile(), $usedFor, $name).'/complete');
}

/** @return list<string> every file of the media library, incoming ones too */
function pictureFiles(string $folder = 'catalog'): array
{
    return Storage::disk('local')->allFiles($folder);
}

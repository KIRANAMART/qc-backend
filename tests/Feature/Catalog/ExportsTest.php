<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Infrastructure\Notifications\FileJobEnded;
use App\Modules\Identity\Domain\Models\AuditEntry;
use Database\Factories\ProductFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/*
 * KAN-407 (CAT-B3.2): product export under /admin/v1/catalog/exports.
 */

require_once __DIR__.'/../../Support/catalog.php';
require_once __DIR__.'/../../Support/products.php';
require_once __DIR__.'/../../Support/product-files.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['filesystems.disks.local.root' => storage_path('framework/testing/media-'.Str::random(8))]);
    Storage::forgetDisk('local');
    Notification::fake();
});

afterEach(fn () => File::deleteDirectory(config('filesystems.disks.local.root')));

it('needs the permission to look at imports and exports', function (): void {
    $job = catalogStaff()->postJson(EXPORTS)->assertCreated()->json('data.id');
    $support = catalogStaff('support');
    foreach ([['POST', EXPORTS], ['GET', EXPORTS.'/count'], ['GET', EXPORTS."/{$job}"], ['GET', EXPORTS."/{$job}/file"]] as [$method, $url]) {
        $support->json($method, $url)->assertForbidden();
    }
    // An export changes nothing, so a city role may.
    catalogCityStaff()->postJson(EXPORTS)->assertCreated();
    catalogStaff()->getJson(IMPORTS."/{$job}")->assertNotFound();
});

it('exports products with a line per pack size', function (): void {
    Attribute::factory()->create(['code' => 'flavour', 'name' => 'Flavour', 'type' => 'text', 'belongs_to' => 'pack_size', 'used_in' => 'all_categories']);
    $admin = catalogStaff();
    $milk = $admin->postJson(PRODUCTS, activeBody(['description' => '=HYPERLINK("http://bad.example")', 'pack_sizes' => [
        packSize(['mrp_paise' => 2850, 'barcode' => '08901234567890', 'attributes' => [answer('flavour', 'Plain')]]), packSize(['size' => 1.5, 'unit' => 'l', 'status' => 'hidden']),
    ]]))->assertCreated()->json('data');
    $admin->postJson(PRODUCTS, draftBody(['name' => 'Curd']))->assertCreated();

    $admin->getJson(EXPORTS.'/count')->assertOk()->assertJsonPath('data', ['products' => 2, 'rows' => 3, 'max_rows' => 50000]);
    $job = $admin->postJson(EXPORTS)->assertCreated()->assertJsonPath('data.kind', 'export')->json('data');
    $admin->getJson(EXPORTS."/{$job['number']}")->assertJsonPath('data.status', 'done')->assertJsonPath('data.rows', 3)->assertJsonPath('data.products', 2);

    $csv = (string) $this->get($admin->getJson(EXPORTS."/{$job['id']}/file")->json('data.url'))->streamedContent();
    $rows = rowsOf($csv);
    expect(substr($csv, 0, 3))->toBe("\xEF\xBB\xBF")->and($csv)->toContain("'=HYPERLINK")
        ->and($rows)->toHaveCount(3)
        ->and($rows[0])->toMatchArray([
            'product_number' => $milk['number'], 'name' => 'Toned milk', 'brand' => $milk['brand']['name'], 'category' => 'All Milk > Milk', 'food_type' => 'Veg', 'shelf_life_days' => '2',
            'country_of_origin' => 'India', 'maker_role' => 'manufacturer', 'size' => '500', 'unit' => 'ml', 'mrp' => '28.50', 'barcode' => '08901234567890', 'size_status' => 'active', 'attr_flavour' => 'Plain',
        ])
        ->and($rows[1])->toMatchArray(['product_number' => $milk['number'], 'name' => 'Toned milk', 'size' => '1.5', 'size_status' => 'hidden', 'attr_flavour' => ''])
        ->and($rows[2])->toMatchArray(['name' => 'Curd', 'status' => 'draft', 'size' => '', 'brand' => '']);
    Notification::assertCount(1);
    Notification::assertSentTimes(FileJobEnded::class, 1);
    expect(AuditEntry::query()->where('action', 'export.created')->count())->toBe(1);

    // The same file back changes nothing.
    $import = checkedFile($admin, $csv);
    expect($import['counts'])->toMatchArray(['products' => 2, 'unchanged' => 2, 'changed' => 0, 'left_out' => 0]);
});

/** @return array<string, mixed> the import after its check */
function checkedFile(TestCase $staff, string $csv): array
{
    $id = checkFile($staff, $csv)->assertOk()->json('data.id');

    return $staff->getJson(IMPORTS."/{$id}")->json('data');
}

it('exports only what was picked', function (): void {
    $milk = Product::factory()->create(['name' => 'Milk', 'category_id' => shelf()->id]);
    Product::factory()->create(['name' => 'Rice', 'category_id' => shelf('Rice', 'grocery')->id]);
    Product::factory()->draft()->create(['name' => 'Curd', 'category_id' => shelf()->id]);
    $admin = catalogStaff();
    $names = function (array $filters) use ($admin): array {
        $id = $admin->postJson(EXPORTS, $filters)->assertCreated()->json('data.id');

        return array_column(downloadRows($admin, EXPORTS."/{$id}/file"), 'name');
    };

    expect($names(['category_id' => strtoupper((string) shelf()->parent_id), 'status' => 'active']))->toBe(['Milk'])
        ->and($names(['status' => 'draft']))->toBe(['Curd'])
        ->and($names(['brand_id' => strtolower((string) Str::ulid())]))->toBe([]);
    $prices = $admin->postJson(EXPORTS, ['columns' => 'prices', 'status' => 'active'])->json('data.id');
    expect(downloadRows($admin, EXPORTS."/{$prices}/file")[0])->toBe([
        'product_number' => $milk->displayNumber(), 'name' => 'Milk', 'sku' => $milk->variants[0]->sku, 'size' => '500', 'unit' => 'g', 'mrp' => '50.00', 'size_status' => 'active',
    ]);
    $admin->postJson(EXPORTS, ['status' => 'new'])->assertStatus(400);
});

it('refuses an export that is too large, and a file that is gone', function (): void {
    ProductFactory::addPackSize(Product::factory()->create(), ['size' => 1, 'unit' => 'kg']);
    config(['catalog.files.max_export_rows' => 1]);
    $admin = catalogStaff();
    $admin->postJson(EXPORTS)->assertStatus(409)->assertJsonPath('code', 'EXPORT_TOO_LARGE')->assertJsonPath('rows', 2);

    config(['catalog.files.max_export_rows' => 2]);
    $id = $admin->postJson(EXPORTS)->assertCreated()->json('data.id');
    FileJob::query()->update(['has_file' => false]);
    $admin->getJson(EXPORTS."/{$id}/file")->assertNotFound()->assertJsonPath('code', 'FILE_NOT_AVAILABLE');
});

it('exports 5,000 lines without a query per line', function (): void {
    $category = shelf();
    $now = now();
    $ids = array_map(fn (): string => strtolower((string) Str::ulid()), range(1, 2500));
    foreach (array_chunk($ids, 500) as $chunk) {
        DB::table('catalog.products')->insert(array_map(fn (string $id): array => [
            'id' => $id, 'number' => DB::raw("nextval('catalog.product_number')"), 'name' => "Milk {$id}", 'category_id' => $category->id, 'sold_as' => 'packed', 'status' => 'draft',
            'status_changed_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ], $chunk));
        DB::table('catalog.product_variants')->insert(array_merge(...array_map(fn (string $id): array => array_map(fn (int $size): array => [
            'id' => strtolower((string) Str::ulid()), 'product_id' => $id, 'position' => $size, 'size' => $size, 'unit' => 'l', 'mrp_paise' => 5400, 'sku' => strtoupper(substr($id, -20))."-{$size}",
            'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
        ], [1, 2]), $chunk)));
    }
    $admin = catalogStaff();

    DB::enableQueryLog();
    $id = $admin->postJson(EXPORTS)->assertCreated()->json('data.id');
    expect(count(DB::getQueryLog()))->toBeLessThan(100);
    DB::disableQueryLog();
    expect(downloadRows($admin, EXPORTS."/{$id}/file"))->toHaveCount(5000);
});

<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\FileJob;
use App\Modules\Catalog\Domain\Models\Image;
use App\Modules\Catalog\Domain\Models\ImportProduct;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Catalog\Domain\Models\TaxClass;
use App\Modules\Catalog\Infrastructure\Jobs\RunFileJob;
use App\Modules\Catalog\Infrastructure\Notifications\FileJobEnded;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/*
 * KAN-407 (CAT-B3.2): product import under /admin/v1/catalog/imports. In tests the queue runs at once, so a check or an
 * import is done when the call returns.
 */

require_once __DIR__.'/../../Support/catalog.php';
require_once __DIR__.'/../../Support/products.php';
require_once __DIR__.'/../../Support/product-files.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['filesystems.disks.local.root' => storage_path('framework/testing/media-'.Str::random(8))]);
    Storage::forgetDisk('local');
    Notification::fake();
    shelf();
    Brand::factory()->create(['name' => 'Amul']);
    TaxClass::factory()->create(['name' => 'GST 5 milk']);
    Image::factory()->create(['file_name' => 'milk.jpg']);
});

afterEach(fn () => File::deleteDirectory(config('filesystems.disks.local.root')));

it('needs the permissions of the product form, and all cities for changes', function (): void {
    $id = checkFile(catalogStaff(), csvOf([milkLine()]))->assertOk()->json('data.id');
    $one = IMPORTS."/{$id}";
    $reads = [['GET', $one], ['GET', "{$one}/products"], ['GET', "{$one}/file"], ['GET', IMPORTS.'/template'], ['GET', '/admin/v1/catalog/file-jobs']];
    $changes = [['POST', IMPORTS], ['POST', "{$one}/check"], ['POST', "{$one}/start"], ['POST', "{$one}/stop"]];

    app('auth')->forgetGuards();
    foreach ([...$reads, ...$changes] as [$method, $url]) {
        $this->withToken('nobody')->json($method, $url)->assertUnauthorized();
    }
    $support = catalogStaff('support');
    foreach ([...$reads, ...$changes] as [$method, $url]) {
        $support->json($method, $url)->assertForbidden();
    }
    $city = catalogCityStaff();
    foreach ($reads as [$method, $url]) {
        $city->json($method, $url)->assertOk();
    }
    foreach ($changes as [$method, $url]) {
        $city->json($method, $url)->assertForbidden()->assertJsonPath('detail', 'Only staff with access to all cities can change the catalog.');
    }
    expect(Product::query()->exists())->toBeFalse();
});

it('gives a template with every column, and skips its examples', function (): void {
    Attribute::factory()->create(['code' => 'flavour', 'name' => 'Flavour', 'type' => 'text', 'belongs_to' => 'pack_size', 'used_in' => 'all_categories']);
    $admin = catalogStaff();
    $csv = (string) $admin->get(IMPORTS.'/template')->assertOk()->assertHeader('Content-Type', 'text/csv; charset=utf-8')->getContent();

    expect(rowsOf($csv)[0])->toHaveKeys(['product_number', 'name', 'mrp', 'attr_flavour'])
        ->and(catalogErrors(checkFile($admin, $csv)))->toBe(['file' => 'This file has no products. Fill in the lines below the column names.']);
});

it('refuses a file it can\'t use at once', function (string $csv, string $message): void {
    expect(catalogErrors(checkFile(catalogStaff(), $csv))['file'])->toContain($message);
})->with([
    'empty' => ['', 'is empty'],
    'Excel' => ["PK\x03\x04\xFF\xFE", 'CSV UTF-8'],
    'no column names' => ["Toned milk,Amul\nCurd,Amul", 'column names'],
    'a column twice' => ["name,brand,Name\nMilk,Amul,Curd", 'name is in the file twice'],
    'too many lines' => ["name\n".implode("\n", array_map(fn (int $i): string => "Milk {$i}", range(1, 5001))), 'more than 5,000 lines'],
]);

it('refuses other files before the upload', function (): void {
    $errors = catalogErrors(catalogStaff()->postJson(IMPORTS, ['file_name' => 'products.xlsx', 'size_bytes' => 11 * 1024 * 1024, 'mode' => 'x']));
    expect(array_keys($errors))->toEqualCanonicalizing(['file_name', 'size_bytes', 'mode']);
    catalogErrors(catalogStaff()->postJson(IMPORTS.'/'.catalogStaff()->postJson(IMPORTS, ['file_name' => 'a.csv', 'size_bytes' => 1, 'mode' => 'add_new'])->json('data.id').'/check'));
});

it('shows what a file would do, then does it', function (): void {
    $admin = catalogStaff('admin', ['name' => 'Priya Nair']);
    $csv = csvOf([
        milkLine(['colour' => 'blue']),
        milkLine(['brand' => 'AMUL', 'category' => '', 'size' => '1', 'unit' => 'L', 'mrp' => '₹1,054.50', 'sku' => 'milk-1l', 'barcode' => '8901234567890']),
        ['name' => 'Curd', 'category' => 'all milk>milk', 'brand' => 'no brand', 'size' => '200', 'unit' => 'g', 'mrp' => '20'],
    ]);

    $id = checkFile($admin, $csv)->assertOk()->json('data.id');
    $admin->getJson(IMPORTS."/{$id}")->assertJsonPath('data.status', 'checked')->assertJsonPath('data.rows', 3)->assertJsonPath('data.ignored_columns', ['colour'])
        ->assertJsonPath('data.counts', ['products' => 2, 'checked' => 2, 'new' => 2, 'changed' => 0, 'unchanged' => 0, 'drafts' => 1, 'left_out' => 0, 'left_out_rows' => 0, 'saved' => 0, 'lower_mrps' => 0])
        ->assertJsonPath('data.has_error_file', false);
    expect(Product::query()->exists())->toBeFalse();
    $drafts = $admin->getJson(IMPORTS."/{$id}/products?show=drafts")->assertOk()->assertJsonPath('data.0.name', 'Curd')->assertJsonPath('data.0.lines', [4])->json('data.0.missing');
    expect($drafts)->toContain('Add at least one image.', 'Pick a tax class.');

    $admin->postJson(IMPORTS."/{$id}/start")->assertOk();
    $admin->postJson(IMPORTS."/{$id}/start")->assertStatus(409)->assertJsonPath('code', 'FILE_JOB_WRONG_STATUS');
    $admin->getJson(IMPORTS."/{$id}")->assertJsonPath('data.status', 'done')->assertJsonPath('data.counts.saved', 2);

    $milk = Product::query()->with(['variants', 'answers', 'images', 'brand'])->where('name', 'Toned milk')->sole();
    expect($milk->status->value)->toBe('active')->and($milk->brand->name)->toBe('Amul')->and($milk->created_by_name)->toBe('Priya Nair')
        ->and($milk->label_care)->toBe('+91 80000 00000')
        ->and($milk->answers)->toHaveCount(4)->and($milk->images)->toHaveCount(1)
        ->and($milk->variants->map(fn (ProductVariant $variant): array => [$variant->label(), $variant->mrp_paise])->all())->toBe([['500 ml', 2800], ['1 l', 105450]])
        ->and($milk->variants[1]->sku)->toBe('MILK-1L')->and($milk->variants[1]->barcode)->toBe('8901234567890')
        ->and(Product::query()->where('name', 'Curd')->sole()->status->value)->toBe('draft')
        ->and(productEvents('created'))->toHaveCount(2);

    $admin->getJson(PRODUCTS."?import_id={$id}")->assertJsonPath('meta.total', 2);
    $admin->getJson('/admin/v1/catalog/file-jobs?kind=import')->assertJsonPath('data.0.products', 2)->assertJsonPath('data.0.created_by', 'Priya Nair');
    $user = StaffUser::query()->where('name', 'Priya Nair')->sole();
    Notification::assertSentToTimes($user, FileJobEnded::class, 1);
    Notification::assertSentTo($user, function (FileJobEnded $mail) use ($user): bool {
        return str_contains((string) $mail->toMail($user)->render(), '2 new products (1 as drafts)');
    });
    expect(AuditEntry::query()->whereIn('action', ['import.started', 'import.finished'])->where('actor_id', $user->id)->count())->toBe(2)
        ->and(AuditEntry::query()->where('action', 'product.created')->where('actor_id', $user->id)->count())->toBe(2);
});

it('leaves out every line of a product with a problem and explains each cell', function (): void {
    $taken = Product::factory()->create(['name' => 'Ghee', 'brand_id' => Brand::query()->value('id')]);
    $admin = catalogStaff();
    $csv = csvOf([
        milkLine(['size' => 'half']),
        milkLine(['size' => '1', 'unit' => 'litres', 'status' => 'draft']),
        milkLine(['name' => 'A1', 'brand' => 'Amull', 'category' => 'All Milk > Milks', 'tax_class' => 'nope', 'mrp' => 'free', 'barcode' => '8.90123E+12', 'storage' => 'warm', 'image_files' => 'x.jpg']),
        milkLine(['name' => 'A2', 'fssai' => '12', 'barcode' => '8901234567891', 'shelf_life_days' => '0']),
        milkLine(['name' => 'Ghee']),
        milkLine(['name' => 'A3', 'barcode' => '8901234567890']),
        milkLine(['name' => 'A4', 'barcode' => '08901234567890']),
        milkLine(['name' => '']),
        milkLine(['name' => 'A5', 'product_number' => 'PR-999999']),
        milkLine(['name' => 'Good']),
        milkLine(['name' => 'A6', 'brand' => '[empty]', 'category' => '']),
    ]);
    $id = checkFile($admin, $csv)->assertOk()->json('data.id');

    expect(importProblems($admin, $id))->toMatchArray([
        '2.size' => 'Write only the number here, and the unit in its own column.',
        '3.unit' => 'Write one of these: g, kg, ml, l, piece, pack.',
        '3.status' => 'Line 2 says something else for the same product. Write the same on every line, or leave it empty.',
        '4.brand' => 'No brand has this name. Did you mean "Amul"?',
        '4.category' => 'No category has this path. Did you mean "All Milk > Milk"?',
        '4.tax_class' => 'No tax class has this name. Copy the name from Tax and HSN.',
        '4.mrp' => 'Write the price in rupees, like 28 or 28.50.',
        '4.barcode' => 'Excel shortened this number. Format the column as Text and enter the barcode again.',
        '4.storage' => 'Write one of these: Room temperature, Chilled, Frozen.',
        '4.image_files' => 'x.jpg is not in the media library. Upload it there first.',
        '5.fssai' => 'The FSSAI number has 14 digits.',
        '5.barcode' => 'The last digit does not fit. Check the number again.',
        '6.name' => 'Amul already has a product with this name.',
        '8.barcode' => 'Line 7 has the same for another product.',
        '9.name' => 'Fill in the name, or the number of a product that is in the catalog.',
        '10.product_number' => 'No product has this number. Leave it empty for a new product.',
        '12.brand' => 'This can\'t be empty.',
    ]);

    $admin->postJson(IMPORTS."/{$id}/start")->assertOk();
    $admin->getJson(IMPORTS."/{$id}")->assertJsonPath('data.counts.saved', 2)->assertJsonPath('data.counts.left_out', 8)->assertJsonPath('data.counts.left_out_rows', 9);
    expect(Product::query()->whereKeyNot($taken->id)->pluck('name')->sort()->values()->all())->toBe(['A3', 'Good']);

    // The error file: every line that was left out, as sent, ready to correct and import.
    $rows = downloadRows($admin, IMPORTS."/{$id}/error-file");
    expect(array_column($rows, 'line'))->toBe(['2', '3', '4', '5', '6', '8', '9', '10', '12'])
        ->and($rows[0]['problem'])->toBe('size: Write only the number here, and the unit in its own column.')
        ->and($rows[2]['problem'])->toContain('mrp: Write the price')->toContain(' | ')
        ->and($rows[0]['customer_care'])->toBe('+91 80000 00000');
    $rows[0]['size'] = '500';
    $rows[1]['unit'] = 'l';
    $rows[1]['status'] = '';
    expect(importFile($admin, csvOf([$rows[0], $rows[1]]))['counts'])->toMatchArray(['saved' => 1, 'left_out' => 0]);
});

it('takes an empty brand for the brand on the other lines of the name', function (): void {
    Brand::factory()->create(['name' => 'Nandini']);
    $admin = catalogStaff();
    $more = ['brand' => '', 'category' => '', 'size' => '1', 'unit' => 'l'];
    $counts = importFile($admin, csvOf([milkLine(['name' => 'Taaza']), milkLine(['name' => 'taaza'] + $more)]))['counts'];
    expect($counts)->toMatchArray(['products' => 1, 'saved' => 1])->and(ProductVariant::query()->count())->toBe(2);

    // Two brands have a product with this name, so the line could be of either.
    $counts = importFile($admin, csvOf([milkLine(['name' => 'Gold']), milkLine(['name' => 'Gold', 'brand' => 'Nandini']), milkLine(['name' => 'Gold'] + $more)]))['counts'];
    expect($counts)->toMatchArray(['products' => 3, 'saved' => 2, 'left_out' => 1]);
});

it('changes products by number or SKU, and only what the file says', function (): void {
    // The links to the images have the time in them.
    $this->freezeSecond();
    $flavour = Attribute::factory()->create(['code' => 'flavour', 'name' => 'Flavour', 'type' => 'text', 'belongs_to' => 'pack_size', 'used_in' => 'all_categories']);
    $admin = catalogStaff();
    $one = $admin->postJson(PRODUCTS, activeBody(['pack_sizes' => [packSize(['barcode' => '8901234567890', 'attributes' => [['attribute_id' => $flavour->id, 'value' => 'Plain']]]), packSize(['size' => 1, 'unit' => 'l'])]]))->assertCreated()->json('data');
    $two = $admin->postJson(PRODUCTS, activeBody(['name' => 'Curd', 'unbranded' => true, 'brand_id' => null]))->assertCreated()->json('data');

    $id = checkFile($admin, csvOf([
        ['product_number' => $one['number'], 'size' => '0.5', 'unit' => 'l', 'mrp' => '27.50', 'description' => '[empty]', 'barcode' => '[empty]'],
        ['product_number' => $one['number'], 'size' => '2', 'unit' => 'l', 'mrp' => '110'],
        ['sku' => strtolower($two['pack_sizes'][0]['sku']), 'mrp' => '30', 'description' => 'Fresh'],
    ]))->assertOk()->json('data.id');
    $admin->getJson(IMPORTS."/{$id}")->assertJsonPath('data.counts.changed', 2)->assertJsonPath('data.counts.lower_mrps', 1);
    $changes = $admin->getJson(IMPORTS."/{$id}/products")->json('data');
    expect($changes[0]['changed_columns'])->toEqualCanonicalizing(['description', 'mrp', 'barcode', 'size', 'unit'])
        ->and($changes[1]['changed_columns'])->toEqualCanonicalizing(['description', 'mrp']);
    $admin->postJson(IMPORTS."/{$id}/start")->assertOk();

    $after = $admin->getJson(PRODUCTS."/{$one['id']}")->json('data');
    expect(array_map(fn (array $size): array => [$size['label'], $size['mrp_paise'], $size['barcode']], $after['pack_sizes']))
        ->toBe([['0.5 l', 2750, null], ['1 l', 2800, null], ['2 l', 11000, null]])
        ->and($after['pack_sizes'][0]['sku'])->toBe($one['pack_sizes'][0]['sku'])->and($after['pack_sizes'][0]['attributes'][0]['value'])->toBe('Plain')
        ->and($after['description'])->toBeNull()->and($after['name'])->toBe($one['name'])->and($after['label'])->toEqual($one['label'])->and($after['images'])->toEqual($one['images'])
        ->and($after['attributes'])->toEqual($one['attributes']);
    expect($admin->getJson(PRODUCTS."/{$two['id']}")->json('data.description'))->toBe('Fresh');
});

it('explains changes it can\'t make', function (): void {
    $admin = catalogStaff();
    $two = $admin->postJson(PRODUCTS, activeBody(['pack_sizes' => [packSize(), packSize(['size' => 1, 'unit' => 'l'])]]))->assertCreated()->json('data');
    $other = $admin->postJson(PRODUCTS, activeBody(['name' => 'Curd']))->assertCreated()->json('data');
    $third = $admin->postJson(PRODUCTS, activeBody(['name' => 'Paneer']))->assertCreated()->json('data');
    $fourth = $admin->postJson(PRODUCTS, activeBody(['name' => 'Butter']))->assertCreated()->json('data');

    $id = checkFile($admin, csvOf([
        ['product_number' => $two['number'], 'mrp' => '5'],
        ['product_number' => $two['number'], 'sku' => 'NEW-SKU'],
        ['product_number' => $two['number'], 'sku' => $other['pack_sizes'][0]['sku']],
        ['product_number' => $other['number'], 'tax_class' => '[empty]', 'status' => 'draft'],
        ['product_number' => $third['number'], 'sold_as' => 'loose'],
        ['product_number' => $fourth['number'], 'tax_class' => '[empty]'],
        ['product_number' => $fourth['number'], 'sku' => $fourth['pack_sizes'][0]['sku'], 'mrp' => '10'],
        ['product_number' => $fourth['number'], 'sku' => $fourth['pack_sizes'][0]['sku'], 'mrp' => '11'],
    ]))->assertOk()->json('data.id');

    expect(importProblems($admin, $id))->toMatchArray([
        '2.size' => 'Fill in the SKU, or size and unit, so we know which pack size it is.',
        '3.sku' => 'The product has no pack size with this SKU. For a new one also fill in size and unit.',
        '4.sku' => 'This SKU belongs to another product.',
        '5.status' => 'It was on sale, so it can\'t be a draft again. Pick Active or Hidden.',
        '6.sold_as' => 'Packed or loose can\'t change after the product was created.',
        '9.sku' => 'This pack size is on line 8 already.',
    ]);
    // An active product must stay complete.
    $gap = checkFile($admin, csvOf([['product_number' => $fourth['number'], 'tax_class' => '[empty]']]))->json('data.id');
    expect(importProblems($admin, $gap))->toBe(['2.tax_class' => 'Pick a tax class.']);
    // "Only add new" never touches the catalog.
    $new = checkFile($admin, csvOf([['product_number' => $fourth['number'], 'name' => 'Butter', 'mrp' => '1']]), 'add_new')->json('data.id');
    expect(importProblems($admin, $new)['2.product_number'])->toContain('in the catalog already');
    $admin->postJson(IMPORTS."/{$new}/start")->assertStatus(409)->assertJsonPath('code', 'IMPORT_NOTHING_TO_DO');
});

it('checks the same file again after the catalog was corrected', function (): void {
    $admin = catalogStaff();
    $id = checkFile($admin, csvOf([milkLine(['brand' => 'Nandini'])]))->json('data.id');
    $admin->getJson(IMPORTS."/{$id}")->assertJsonPath('data.counts.left_out', 1)->assertJsonPath('data.has_error_file', true);

    Brand::factory()->create(['name' => 'Nandini']);
    $admin->postJson(IMPORTS."/{$id}/check")->assertOk();
    $admin->getJson(IMPORTS."/{$id}")->assertJsonPath('data.counts.new', 1)->assertJsonPath('data.counts.left_out', 0)->assertJsonPath('data.has_error_file', false);
    $admin->getJson(IMPORTS."/{$id}/error-file")->assertNotFound()->assertJsonPath('code', 'FILE_NOT_AVAILABLE');

    $this->travel(25)->hours();
    catalogStaff()->postJson(IMPORTS."/{$id}/start")->assertStatus(409)->assertJsonPath('code', 'IMPORT_CHECK_TOO_OLD');
});

it('leaves out a product somebody changed after the check', function (): void {
    $admin = catalogStaff('admin', ['name' => 'Priya Nair']);
    $product = $admin->postJson(PRODUCTS, activeBody())->assertCreated()->json('data');
    $id = checkFile($admin, csvOf([['product_number' => $product['number'], 'mrp' => '30'], milkLine()]))->json('data.id');
    $admin->patchJson(PRODUCTS."/{$product['id']}", formOf($product, ['description' => 'New']))->assertOk();

    $admin->postJson(IMPORTS."/{$id}/start")->assertOk();
    $admin->getJson(IMPORTS."/{$id}")->assertJsonPath('data.counts.saved', 1)->assertJsonPath('data.has_error_file', true);
    expect(array_values(importProblems($admin, $id))[0])->toContain('Priya Nair changed Toned milk after the check')
        ->and(downloadRows($admin, IMPORTS."/{$id}/error-file")[0]['mrp'])->toBe('30');
});

/** Every saved product takes a second, so the job looks at the clock and at the Stop button after each. */
function slowProducts(?Closure $afterFirst = null): void
{
    $first = true;
    Product::created(function () use (&$first, $afterFirst): void {
        usleep(1_050_000);
        if ($first && $afterFirst !== null) {
            $afterFirst();
        }
        $first = false;
    });
}

function work(string $id): void
{
    app()->call([new RunFileJob($id), 'handle']);
}

it('goes to the back of the queue when its time is over, and goes on where it was', function (): void {
    $admin = catalogStaff();
    $id = checkFile($admin, csvOf([milkLine(['name' => 'One']), milkLine(['name' => 'Two'])]))->json('data.id');

    Queue::fake();
    $admin->postJson(IMPORTS."/{$id}/start")->assertOk()->assertJsonPath('data.status', 'running')->assertJsonPath('data.waiting_in_queue', true);
    // A second click.
    $admin->postJson(IMPORTS."/{$id}/start")->assertOk();
    Queue::assertPushedOn('files', RunFileJob::class);
    Queue::assertPushed(RunFileJob::class, 1);

    config(['catalog.files.work_seconds' => 1]);
    slowProducts();
    work($id);
    expect(Product::query()->pluck('name')->all())->toBe(['One']);
    Queue::assertPushed(RunFileJob::class, 2);
    $admin->getJson(IMPORTS."/{$id}")->assertJsonPath('data.status', 'running')->assertJsonPath('data.waiting_in_queue', false)->assertJsonPath('data.counts.saved', 1);

    work($id);
    work($id);
    // Lost and restarted by the clean-up while it was done already.
    work($id);
    expect(Product::query()->pluck('name')->all())->toBe(['One', 'Two']);
    $admin->getJson(IMPORTS."/{$id}")->assertJsonPath('data.status', 'done')->assertJsonPath('data.counts.saved', 2);
    Notification::assertCount(1);
});

it('stops after the current product and goes on when asked', function (): void {
    $admin = catalogStaff();
    $id = checkFile($admin, csvOf([milkLine(['name' => 'One']), milkLine(['name' => 'Two'])]))->json('data.id');
    slowProducts(fn () => $admin->postJson(IMPORTS."/{$id}/stop")->assertOk()->assertJsonPath('data.status', 'stopped'));

    $admin->postJson(IMPORTS."/{$id}/start")->assertOk();
    expect(Product::query()->pluck('name')->all())->toBe(['One']);
    $admin->getJson(IMPORTS."/{$id}")->assertJsonPath('data.status', 'stopped')->assertJsonPath('data.counts.saved', 1)->assertJsonPath('data.goes_on_at_line', 3);
    $admin->postJson(IMPORTS."/{$id}/check")->assertStatus(409);

    $admin->postJson(IMPORTS."/{$id}/start")->assertOk();
    $admin->getJson(IMPORTS."/{$id}")->assertJsonPath('data.status', 'done')->assertJsonPath('data.counts.saved', 2);
    $admin->postJson(IMPORTS."/{$id}/stop")->assertStatus(409)->assertJsonPath('job_status', 'done');
});

it('cancels before the start, and can be checked again', function (): void {
    $admin = catalogStaff();
    $id = checkFile($admin, csvOf([milkLine()]))->json('data.id');

    $admin->postJson(IMPORTS."/{$id}/stop")->assertOk()->assertJsonPath('data.status', 'cancelled');
    $admin->postJson(IMPORTS."/{$id}/start")->assertStatus(409);
    $admin->postJson(IMPORTS."/{$id}/check")->assertOk();
    $admin->getJson(IMPORTS."/{$id}")->assertJsonPath('data.status', 'checked');
});

it('does not work for someone who lost the rights since', function (): void {
    $admin = catalogStaff('admin', ['name' => 'Priya Nair']);
    $id = checkFile($admin, csvOf([milkLine()]))->json('data.id');
    Queue::fake();
    $admin->postJson(IMPORTS."/{$id}/start")->assertOk();
    DB::table('identity.staff_user_roles')->delete();

    work($id);
    expect(Product::query()->exists())->toBeFalse();
    $other = catalogStaff();
    $other->getJson(IMPORTS."/{$id}")->assertJsonPath('data.status', 'failed')->assertJsonPath('data.problem', 'Priya Nair may not do this any more. Someone else can send the file again.');

    // Somebody else goes on, in their own name.
    $other->postJson(IMPORTS."/{$id}/start")->assertOk();
    work($id);
    expect(Product::query()->count())->toBe(1);
});

it('says so when something goes wrong on our side', function (): void {
    $admin = catalogStaff();
    $id = checkFile($admin, csvOf([milkLine()]))->json('data.id');
    Queue::fake();
    $admin->postJson(IMPORTS."/{$id}/start")->assertOk();

    (new RunFileJob($id))->failed(new RuntimeException('Disk full'));
    $admin->getJson(IMPORTS."/{$id}")->assertJsonPath('data.status', 'failed')->assertJsonPath('data.goes_on_at_line', 2);
    Notification::assertCount(1);
});

it('deletes old files and jobs, and restarts lost ones', function (): void {
    $admin = catalogStaff();
    $done = importFile($admin, csvOf([milkLine(), milkLine(['name' => 'Bad', 'mrp' => 'x'])]))['id'];
    $upload = $admin->postJson(IMPORTS, ['file_name' => 'a.csv', 'size_bytes' => 9, 'mode' => 'add_new'])->json('data.id');
    $lost = checkFile($admin, csvOf([milkLine(['name' => 'Lost'])]))->json('data.id');
    Queue::fake();
    $admin->postJson(IMPORTS."/{$lost}/start")->assertOk();
    $this->artisan('catalog:clean-up-files')->assertSuccessful();
    Queue::assertPushed(RunFileJob::class, 1);
    expect(FileJob::query()->count())->toBe(3)->and(pictureFiles("catalog/files/{$done}"))->toHaveCount(2);

    $this->travel(31)->days();
    $this->artisan('catalog:clean-up-files')->assertSuccessful();
    Queue::assertPushed(RunFileJob::class, 2);
    expect(FileJob::query()->find($upload))->toBeNull()->and(pictureFiles("catalog/files/{$done}"))->toBe([])
        ->and(ImportProduct::query()->where('file_job_id', $done)->exists())->toBeFalse();
    // The numbers stay.
    catalogStaff()->getJson(IMPORTS."/{$done}")->assertJsonPath('data.counts.saved', 1)->assertJsonPath('data.has_file', false);

    $this->travel(60)->days();
    $this->artisan('catalog:clean-up-files')->assertSuccessful();
    expect(FileJob::query()->pluck('id')->all())->toBe([$lost]);
});

it('imports 5,000 lines and returns a file with an error per line', function (): void {
    $admin = catalogStaff();
    // 250 products with 20 sizes each; every 25th has a wrong price in its second line.
    $lines = [];
    foreach (range(1, 250) as $i) {
        foreach (range(1, 20) as $size) {
            $lines[] = milkLine(['name' => "Milk {$i}", 'sku' => "MILK-{$i}-{$size}", 'size' => (string) ($size * 100), 'mrp' => $i % 25 === 0 && $size === 2 ? '-5' : '54']);
        }
    }
    $import = importFile($admin, csvOf($lines));

    expect($import['rows'])->toBe(5000)
        ->and($import['counts'])->toMatchArray(['products' => 250, 'saved' => 240, 'left_out' => 10, 'left_out_rows' => 200])
        ->and(Product::query()->where('status', 'active')->count())->toBe(240)->and(ProductVariant::query()->count())->toBe(4800);
    $rows = downloadRows($admin, IMPORTS."/{$import['id']}/error-file");
    expect($rows)->toHaveCount(200)
        ->and([$rows[0]['line'], $rows[0]['problem']])->toBe(['482', 'Another line of this product has a problem (line 483).'])
        ->and([$rows[1]['line'], $rows[1]['problem'], $rows[1]['mrp']])->toBe(['483', 'mrp: Write the price in rupees, like 28 or 28.50.', '-5'])
        ->and(count(array_filter(array_column($rows, 'problem'))))->toBe(200);
});

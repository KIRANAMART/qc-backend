<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Inventory\Application\StockFiles\FindFileOwner;
use App\Modules\Inventory\Application\StockFiles\SaveStockLines;
use App\Modules\Inventory\Domain\Models\StockFile;
use App\Modules\Inventory\Domain\Models\StockMovement;
use App\Modules\Inventory\Infrastructure\Jobs\RunStockFile;
use App\Support\Files\Csv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

/*
 * KAN-502 / KAN-535: the stock of a location from a CSV file. In tests the queue runs at once, so a check or a save is done
 * when the call returns.
 */

require_once __DIR__.'/../../Support/vendor-stock.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    useOwnLocalDisk();
    $this->place = pricingVendor();
    $this->place->update(['name' => 'JP Nagar']);
    $this->shop = $this->place->vendor;
});

afterEach(fn () => deleteOwnLocalDisk());

/** @return list<list<string>> */
function openedCsv(string $url): array
{
    return array_values(iterator_to_array(Csv::read(test()->get($url)->assertOk()->streamedContent())));
}

it('needs an owner or manager, and never opens a file of another vendor', function (): void {
    $milk = goods($this->place);
    $me = vendorPortal($this->shop);
    $id = stockFile($me, $this->place, [skuOf($milk).',12,,,,']);
    $one = MY_FILES."/{$id}";
    $calls = [['GET', MY_FILES], ['GET', $one], ['GET', "{$one}/rows"], ['GET', "{$one}/file"], ['GET', "{$one}/error-file"], ['POST', MY_FILES], ['POST', "{$one}/check"], ['POST', "{$one}/start"], ['POST', "{$one}/cancel"],
        ['GET', MY_STOCK.'/download'], ['GET', MY_STOCK.'/download-size']];
    app('auth')->forgetGuards();
    foreach ($calls as [$method, $url]) {
        $this->withToken('nobody')->json($method, $url)->assertUnauthorized();
    }
    $packer = vendorPortal($this->shop, 'packer');
    foreach ($calls as [$method, $url]) {
        $packer->json($method, $url)->assertForbidden();
    }
    $other = vendorPortal(($otherPlace = pricingVendor())->vendor);
    $other->getJson(MY_FILES)->assertOk()->assertJsonCount(0, 'data');
    foreach (array_slice($calls, 1, 4) as [$method, $url]) {
        $other->json($method, $url)->assertNotFound();
    }
    foreach (['check', 'start', 'cancel'] as $action) {
        $other->postJson("{$one}/{$action}")->assertNotFound();
    }
    $other->postJson(MY_FILES, ['location_id' => $this->place->id, 'file_name' => 'a.csv', 'size_bytes' => 9])->assertNotFound();
    $other->getJson(MY_STOCK."/download?location_id={$this->place->id}")->assertNotFound();
    // The SKU of a product only the first vendor sells.
    $file = stockFile($other, $otherPlace, [skuOf($milk).',12,,,,']);
    $other->getJson(MY_FILES."/{$file}/rows")->assertJsonPath('data.0.status', 'left_out')->assertJsonPath('data.0.problem', "You don't sell this at {$otherPlace->name}")->assertJsonPath('data.0.product', null);
    expect(StockMovement::query()->count())->toBe(0);
});

it('gives a result for every row, saves the good ones and an error file for the rest', function (): void {
    $names = ['Up', 'Down', 'First', 'Same', 'Closed', 'Level', 'Held', 'Twice', 'Off', 'Word'];
    $goods = array_combine($names, array_map(fn (string $name) => goods($this->place, $name), $names));
    $me = vendorPortal($this->shop);
    foreach (['Up', 'Down', 'Same', 'Closed', 'Level', 'Held', 'Twice', 'Off', 'Word'] as $name) {
        typeStock($me, $goods[$name], 10);
    }
    promise($goods['Held'], 4);
    $goods['Off']->variant->product->update(['status' => 'hidden']);
    $sku = array_map(skuOf(...), $goods);
    $lines = StockMovement::query()->count();

    $id = stockFile($me, $this->place, [
        "{$sku['Up']},25,10,,,JP Nagar",   // 2
        "{$sku['Down']},0,10,,,",          // 3
        "{$sku['First']},7,,,3,",          // 4
        "{$sku['Same']},10,10,,,",         // 5
        "{$sku['Closed']},,10,yes,,",      // 6
        "{$sku['Level']},10,10,no,5,",     // 7
        "{$sku['Held']},3,10,,,",          // 8
        "{$sku['Twice']},1,10,,,",         // 9
        "{$sku['Twice']},2,10,,,",         // 10
        "{$sku['Off']},5,10,,,",           // 11
        "{$sku['Word']},12 packs,10,,,",   // 12
        "{$sku['Word']}-9,5,,,,",          // 13
    ]);
    $file = $me->getJson(MY_FILES."/{$id}")->assertOk()->assertJsonPath('data.status', 'checked')->assertJsonPath('data.rows', 12)->assertJsonPath('data.location.name', 'JP Nagar');
    expect($file->json('data.counts'))->toEqual(['change' => 5, 'up' => 1, 'down' => 1, 'first' => 1, 'sold_out' => 1, 'sell_again' => 0, 'levels' => 2, 'unchanged' => 1, 'left_out' => 6, 'look_again' => 0, 'out_after' => 2, 'saved' => 0])
        ->and(StockMovement::query()->count())->toBe($lines);
    $problems = collect($me->getJson(MY_FILES."/{$id}/rows?show=problems")->assertOk()->json('data'))->pluck('problem', 'line')->all();
    expect($problems)->toBe([
        8 => '4 are in open orders. Type 4 or more.',
        9 => 'Line 10 has the same product. Keep one of them',
        10 => 'Line 9 has the same product. Keep one of them',
        11 => 'We took this product off sale, so its stock can\'t be changed',
        12 => 'Write a whole number from 0 to 99,999, like 24',
        13 => "You don't sell this at JP Nagar",
    ]);

    $me->postJson(MY_FILES."/{$id}/start")->assertOk()->assertJsonPath('data.status', 'saved')->assertJsonPath('data.counts.saved', 5)->assertJsonPath('data.counts.change', 0)->assertJsonPath('data.counts.out_after', 2);
    $number = $me->getJson(MY_FILES)->assertOk()->json('data.0.number');
    expect(stockRow($me, $goods['Up'])['on_hand'])->toBe(25)
        ->and(stockRow($me, $goods['Down'])['status'])->toBe('out')
        ->and(stockRow($me, $goods['First']))->toMatchArray(['on_hand' => 7, 'low_at' => 3])
        ->and(stockRow($me, $goods['Closed']))->toMatchArray(['on_hand' => 10, 'status' => 'sold_out'])
        ->and(stockRow($me, $goods['Level'])['low_at'])->toBe(5)
        ->and(stockRow($me, $goods['Held'])['on_hand'])->toBe(10)
        // One line in the history for each changed number.
        ->and(StockMovement::query()->count())->toBe($lines + 3);
    $me->getJson(MY_STOCK."/{$goods['Up']->id}/history")->assertJsonPath('data.0.source', 'file')->assertJsonPath('data.0.number', $number)->assertJsonPath('data.0.file_name', 'shelf.csv')->assertJsonPath('data.0.by_name', 'Kavya Shetty');

    $errors = openedCsv($me->getJson(MY_FILES."/{$id}/error-file")->assertOk()->json('data.url'));
    expect($errors)->toHaveCount(7)->and($errors[0])->toBe(['line', 'problem', 'sku', 'stock', 'stock_now', 'sold_out', 'low_at', 'location'])
        ->and($errors[1])->toBe(['8', 'stock: 4 are in open orders. Type 4 or more.', $sku['Held'], '3', '10', '', '', '']);
    expect(openedCsv($me->getJson(MY_FILES."/{$id}/file")->assertOk()->json('data.url')))->toHaveCount(13);
    // A second start saves nothing twice.
    $me->postJson(MY_FILES."/{$id}/start")->assertConflict()->assertJsonPath('code', 'STOCK_FILE_WRONG_STATUS');
    expectLedgerToMatch();
});

it('takes the download back, and leaves rows nobody touched alone', function (): void {
    [$milk, $curd, $dal] = [goods($this->place), goods($this->place, 'Curd'), goods($this->place, 'Dal')];
    $me = vendorPortal($this->shop);
    typeStock($me, $milk, 10);
    typeStock($me, $curd, 2);
    $me->putJson(MY_STOCK.'/levels', ['levels' => [['listing_id' => $curd->id, 'low_at' => 5]]])->assertOk();

    $from = MY_STOCK."/download?location_id={$this->place->id}";
    $me->getJson(str_replace('download', 'download-size', $from))->assertOk()->assertJsonPath('data.rows', 3);
    $rows = array_values(iterator_to_array(Csv::read($me->get($from)->assertOk()->getContent())));
    expect($rows)->toBe([['sku', 'stock', 'stock_now', 'sold_out', 'low_at', 'location', 'product', 'size'],
        [skuOf($curd), '2', '2', '', '5', 'JP Nagar', 'Curd', '500 ml'], [skuOf($dal), '', '', '', '', 'JP Nagar', 'Dal', '500 ml'], [skuOf($milk), '10', '10', '', '', 'JP Nagar', 'Toned milk', '500 ml']])
        ->and(iterator_to_array(Csv::read($me->get("{$from}&only=low")->getContent())))->toHaveCount(2)
        ->and(iterator_to_array(Csv::read($me->get("{$from}&only=not_counted")->getContent())))->toHaveCount(2);

    // Something is packed and marked before the file comes back.
    packed(shelfItem($milk), 1);
    $me->postJson(MY_STOCK."/{$milk->id}/mark-sold-out")->assertNoContent();
    $rows[1][1] = '30';
    $id = stockUpload($me, $this->place, implode("\n", array_map(fn (array $row): string => implode(';', $row), $rows)));
    $me->postJson(MY_FILES."/{$id}/check")->assertOk()->assertJsonPath('data.counts.change', 1)->assertJsonPath('data.counts.unchanged', 2);
    $me->postJson(MY_FILES."/{$id}/start")->assertOk()->assertJsonPath('data.status', 'saved');
    expect(stockRow($me, $milk))->toMatchArray(['on_hand' => 9, 'status' => 'sold_out'])->and(stockRow($me, $curd)['on_hand'])->toBe(30)->and(stockRow($me, $dal)['status'])->toBe('not_counted');
});

it('asks about numbers that moved since the download and large ones', function (): void {
    [$milk, $curd] = [goods($this->place), goods($this->place, 'Curd')];
    $me = vendorPortal($this->shop);
    typeStock($me, $milk, 9);
    typeStock($me, $curd, 1);
    $id = stockFile($me, $this->place, [skuOf($milk).',20,10,,[none],', skuOf($curd).',600,1,,,']);
    expect(array_column($me->getJson(MY_FILES."/{$id}/rows?show=look_again")->json('data'), 'look_again'))->toBe(['moved', 'large']);
    $me->postJson(MY_FILES."/{$id}/start")->assertConflict()->assertJsonPath('code', 'STOCK_FILE_NEEDS_CONFIRMATION')->assertJsonPath('look_again', 2);
    $me->postJson(MY_FILES."/{$id}/start", ['confirm_look_again' => true])->assertOk()->assertJsonPath('data.counts.saved', 2);
    expect(stockRow($me, $milk)['on_hand'])->toBe(20);
});

it('leaves out what changed after the check', function (): void {
    [$packed, $held, $fine] = [goods($this->place, 'A'), goods($this->place, 'B'), goods($this->place, 'C')];
    $me = vendorPortal($this->shop);
    foreach ([$packed, $held, $fine] as $one) {
        typeStock($me, $one, 16);
    }
    $id = stockFile($me, $this->place, [skuOf($packed).',30,,,,', skuOf($held).',2,,,,', skuOf($fine).',30,,,,']);
    packed(shelfItem($packed), 1);
    promise($held, 5);

    $me->postJson(MY_FILES."/{$id}/start")->assertOk()->assertJsonPath('data.status', 'saved')->assertJsonPath('data.counts.saved', 1)->assertJsonPath('data.counts.left_out', 2)->assertJsonPath('data.has_error_file', true);
    expect(array_column($me->getJson(MY_FILES."/{$id}/rows?show=problems")->json('data'), 'problem'))->toBe(['1 went out after the check, 15 are left', '5 are in open orders. Type 5 or more.'])
        ->and(stockOf(shelfItem($packed)))->toBe([15, 0]);
    expectLedgerToMatch();
});

it('refuses files it can not use', function (string $contents, string $message): void {
    goods($this->place);
    $me = vendorPortal($this->shop);
    $id = stockUpload($me, $this->place, $contents);
    $me->postJson(MY_FILES."/{$id}/check")->assertBadRequest()->assertJsonPath('errors.0.field', 'file')->assertJsonPath('errors.0.message', $message);
})->with([
    'another location' => ["sku,stock,location\nX-1,5,HSR Layout", 'This file is for HSR Layout. You chose JP Nagar.'],
    'no columns' => ["product,number\nMilk,5", 'The first row must have the column names. Missing: sku, stock. Start from our download.'],
    'nothing in it' => ["sku,stock\n,", 'This file has no products. Start from our download.'],
    'Excel itself' => ["PK\0\x03", 'This file can\'t be read. In Excel pick "Save as" and then "CSV UTF-8 (Comma delimited)".'],
    'a column twice' => ["sku,stock,stock\nX-1,5,5", 'The column stock is in the file twice.'],
]);

it('takes barcodes too', function (): void {
    $milk = goods($this->place);
    $milk->variant->update(['barcode' => '8901234567890']);
    $me = vendorPortal($this->shop);
    $id = stockFile($me, $this->place, ['8901234567890,5'], 'Barcode,Stock');
    $me->postJson(MY_FILES."/{$id}/start")->assertOk()->assertJsonPath('data.counts.saved', 1);
    expect(stockRow($me, $milk)['on_hand'])->toBe(5);
});

it('wants a new check after an hour, and cancels before saving only', function (): void {
    $milk = goods($this->place);
    $me = vendorPortal($this->shop);
    $id = stockFile($me, $this->place, [skuOf($milk).',5,,,,']);
    $this->travel(61)->minutes();
    $me->postJson(MY_FILES."/{$id}/start")->assertConflict()->assertJsonPath('code', 'STOCK_FILE_CHECK_TOO_OLD');
    $me->postJson(MY_FILES."/{$id}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
    $me->postJson(MY_FILES."/{$id}/start")->assertConflict();
    $me->postJson(MY_FILES."/{$id}/check")->assertOk()->assertJsonPath('data.status', 'checked');
    $me->postJson(MY_FILES."/{$id}/start")->assertOk()->assertJsonPath('data.status', 'saved');
    $me->postJson(MY_FILES."/{$id}/cancel")->assertConflict()->assertJsonPath('code', 'STOCK_FILE_WRONG_STATUS');
    $same = stockFile($me, $this->place, [skuOf($milk).',5,,,,']);
    $me->postJson(MY_FILES."/{$same}/start")->assertConflict()->assertJsonPath('code', 'STOCK_FILE_NOTHING_TO_DO');
});

it('saves one file of a vendor after the other', function (): void {
    [$milk, $curd] = [goods($this->place), goods($this->place, 'Curd')];
    $me = vendorPortal($this->shop);
    $first = stockFile($me, $this->place, [skuOf($milk).',5,,,,']);
    $second = stockFile($me, $this->place, [skuOf($milk).',8,,,,', skuOf($curd).',9,,,,']);
    Queue::fake();
    $me->postJson(MY_FILES."/{$first}/start")->assertOk()->assertJsonPath('data.status', 'saving')->assertJsonPath('data.waits_for', null);
    $me->postJson(MY_FILES."/{$second}/start")->assertOk()->assertJsonPath('data.waits_for.created_by_name', 'Kavya Shetty');

    // The worker of the second one finds the first one still busy.
    app()->call([new RunStockFile($second), 'handle']);
    expect(StockFile::query()->findOrFail($second)->status->value)->toBe('saving')->and(StockMovement::query()->count())->toBe(0);
    app()->call([new RunStockFile($first), 'handle']);
    Queue::assertPushed(RunStockFile::class, fn (RunStockFile $job): bool => $job->stockFileId === $second);
    app()->call([new RunStockFile($second), 'handle']);
    // The first file set the milk after the second was checked.
    $me->getJson(MY_FILES."/{$second}")->assertJsonPath('data.status', 'saved')->assertJsonPath('data.counts.saved', 1)->assertJsonPath('data.counts.left_out', 1);
    expect(stockRow($me, $milk)['on_hand'])->toBe(5);
});

it('saves the rest after it broke off, and nothing twice', function (): void {
    [$milk, $curd] = [goods($this->place), goods($this->place, 'Curd')];
    $me = vendorPortal($this->shop);
    $id = stockFile($me, $this->place, [skuOf($milk).',5,,,,', skuOf($curd).',9,,,,']);
    Queue::fake();
    $me->postJson(MY_FILES."/{$id}/start")->assertOk();
    // One part was saved before the worker died.
    $file = StockFile::query()->findOrFail($id);
    DB::transaction(fn () => app(SaveStockLines::class)($file, app(FindFileOwner::class)->shopOf($file), [$file->lines()->orderBy('line')->firstOrFail()]));
    (new RunStockFile($id))->failed(new RuntimeException('gone'));
    $me->getJson(MY_FILES."/{$id}")->assertJsonPath('data.status', 'failed')->assertJsonPath('data.counts.saved', 1)->assertJsonPath('data.counts.change', 1);

    $me->postJson(MY_FILES."/{$id}/start")->assertOk()->assertJsonPath('data.status', 'saving');
    app()->call([new RunStockFile($id), 'handle']);
    app()->call([new RunStockFile($id), 'handle']);
    $me->getJson(MY_FILES."/{$id}")->assertJsonPath('data.status', 'saved')->assertJsonPath('data.counts.saved', 2);
    expect(StockMovement::query()->count())->toBe(2);
    expectLedgerToMatch();
});

it('stops when the person may not change stock any more', function (): void {
    $milk = goods($this->place);
    $me = vendorPortal($this->shop, 'manager', 'Meena Iyer');
    $id = stockFile($me, $this->place, [skuOf($milk).',5,,,,']);
    Queue::fake();
    $me->postJson(MY_FILES."/{$id}/start")->assertOk();
    VendorUser::query()->where('name', 'Meena Iyer')->update(['role' => 'packer']);
    app()->call([new RunStockFile($id), 'handle']);
    expect(StockFile::query()->findOrFail($id))->status->value->toBe('failed')->problem->toStartWith('Meena Iyer can\'t change')->and(StockMovement::query()->count())->toBe(0);
});

it('cleans up old files and restarts lost ones', function (): void {
    $milk = goods($this->place);
    $me = vendorPortal($this->shop);
    $id = stockFile($me, $this->place, [skuOf($milk).',5,,,,', 'nope,1,,,,']);
    $me->postJson(MY_FILES."/{$id}/start")->assertOk();
    $lost = stockFile($me, $this->place, [skuOf($milk).',6,,,,']);
    StockFile::query()->whereKey($lost)->update(['status' => 'saving', 'started_at' => now(), 'queued_at' => now(), 'updated_at' => now()->subHour()]);
    $this->artisan('inventory:clean-up-files')->assertSuccessful();
    expect(StockFile::query()->findOrFail($lost)->status->value)->toBe('saved');

    $this->travel(31)->days();
    $this->artisan('inventory:clean-up-files')->assertSuccessful();
    $file = StockFile::query()->findOrFail($id);
    expect($file->has_file)->toBeFalse()->and($file->lines()->count())->toBe(0)->and(Storage::disk('local')->allFiles('inventory'))->toBe([]);
    vendorPortal($this->shop)->getJson(MY_FILES."/{$id}/file")->assertNotFound()->assertJsonPath('code', 'FILE_NOT_AVAILABLE');
    $this->travel(60)->days();
    $this->artisan('inventory:clean-up-files')->assertSuccessful();
    expect(StockFile::query()->count())->toBe(0);
});

it('has no files for stock in our dark stores', function (): void {
    $this->shop->update(['delivery_mode' => 'dark_store_stock']);
    $me = vendorPortal($this->shop);
    $me->postJson(MY_FILES, ['location_id' => $this->place->id, 'file_name' => 'a.csv', 'size_bytes' => 9])->assertConflict()->assertJsonPath('code', 'STOCK_COUNTED_BY_US');
    $me->getJson(MY_STOCK."/download-size?location_id={$this->place->id}")->assertConflict();
});

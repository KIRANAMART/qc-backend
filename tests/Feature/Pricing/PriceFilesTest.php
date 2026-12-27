<?php

declare(strict_types=1);

use App\Modules\Pricing\Domain\Models\PriceChange;
use App\Modules\Pricing\Domain\Models\PriceFile;
use App\Modules\Pricing\Domain\Models\PriceFileRow;
use App\Modules\Pricing\Domain\Models\StorePrice;
use App\Modules\Pricing\Infrastructure\Jobs\RunPriceFile;
use App\Modules\Pricing\Infrastructure\Notifications\PriceFileEnded;
use App\Modules\Stores\Domain\Models\City;
use App\Support\Outbox\OutboxMessage;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

/*
 * KAN-441 / KAN-472: prices from a CSV file under /admin/v1/pricing/price-files. In tests the queue runs at once, so a
 * check or a save is done when the call returns.
 */

require_once __DIR__.'/../../Support/pricing.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    useOwnLocalDisk();
    Notification::fake();
});

afterEach(fn () => deleteOwnLocalDisk());

it('needs a permission, and shows files of others only to staff of all cities', function (): void {
    $store = priceStore();
    $size = packOf();
    $id = priceFile(storeStaff('admin'), ["{$store->code},{$size->sku},45,,"]);
    $one = PRICE_FILES."/{$id}";
    $calls = [['GET', PRICE_FILES], ['GET', $one], ['GET', "{$one}/rows"], ['GET', "{$one}/file"], ['GET', "{$one}/error-file"], ['POST', PRICE_FILES], ['POST', "{$one}/check"], ['POST', "{$one}/start"], ['POST', "{$one}/stop"]];
    app('auth')->forgetGuards();
    foreach ($calls as [$method, $url]) {
        $this->withToken('nobody')->json($method, $url)->assertUnauthorized();
    }
    $other = storeStaff(['orders.list.view']);
    foreach ($calls as [$method, $url]) {
        $other->json($method, $url)->assertForbidden();
    }
    $head = storeStaff('city_head', 'city', [$store->city_id]);
    expect($head->getJson(PRICE_FILES)->assertOk()->json('data'))->toBe([]);
    $head->getJson($one)->assertNotFound();
    $head->postJson("{$one}/start")->assertNotFound();
});

it('checks every line, saves the good ones and gives an error file for the rest', function (): void {
    [$one, $two] = [priceStore(), priceStore()];
    $code = $one->city()->value('code');
    [$milk, $curd, $butter] = [packOf(5000), packOf(8000, name: 'Curd'), packOf(3800, ['brand_id' => brandWith('max_discount', 20)->id], 'Butter')];
    $staff = storeStaff('admin', name: 'Asha Rao');
    setPrice($staff, $two, $curd, 7000);
    $before = PriceChange::query()->count();

    $id = priceFile($staff, [
        "{$code},{$milk->sku},45.50,40,July list",   // 2: both stores
        "{$one->code},{$curd->sku},81,,",             // 3: above MRP
        "{$two->code},{$curd->sku},\"₹1,234\",,",     // 4: above MRP too
        "{$one->code},{$butter->sku},30,,",           // 5: below the brand
        "{$two->code},{$butter->sku},abc,,",          // 6: no amount
        "XXX-01,{$milk->sku},45,,",                   // 7
        "{$one->code},NOPE-1,45,,",                   // 8
    ]);

    expect(PriceChange::query()->count())->toBe($before);
    $file = $staff->getJson(PRICE_FILES."/{$id}")->assertOk()->assertJsonPath('data.status', 'checked')->assertJsonPath('data.rows', 7)->assertJsonPath('data.has_error_file', true);
    expect($file->json('data.counts'))->toMatchArray(['change' => 2, 'first' => 2, 'left_out' => 6, 'left_out_lines' => 6, 'saved' => 0]);
    $problems = collect($staff->getJson(PRICE_FILES."/{$id}/rows?show=problems")->assertOk()->json('data'))->pluck('problem', 'line');
    expect($problems[3])->toBe('More than the MRP of ₹80.00. Nobody may sell above MRP.')
        ->and($problems[5])->toBe('Sunrise allows at most 20% off. The lowest price is ₹30.40.')
        ->and($problems[7])->toBe('No store or city of yours has this code')
        ->and($problems[8])->toBe('No pack size has this SKU')
        ->and($problems->keys()->all())->toBe([3, 4, 5, 6, 7, 8]);

    $staff->postJson(PRICE_FILES."/{$id}/start")->assertOk();
    $staff->getJson(PRICE_FILES."/{$id}")->assertJsonPath('data.status', 'done')->assertJsonPath('data.counts.saved', 2);
    foreach ([$one, $two] as $store) {
        expect(storePrice($store, $milk)->only(['price_paise', 'cost_paise', 'updated_by_name']))->toBe(['price_paise' => 4550, 'cost_paise' => 4000, 'updated_by_name' => 'Asha Rao']);
    }
    $line = PriceChange::query()->where('price_file_id', $id)->firstOrFail();
    expect([$line->source->value, $line->note, $line->actor_name])->toBe(['file', 'July list', 'Asha Rao'])
        ->and(array_column(priceEvents(), 'source'))->toBe(['hand', 'file', 'file']);
    Notification::assertSentTimes(PriceFileEnded::class, 1);

    $link = $staff->getJson(PRICE_FILES."/{$id}/error-file")->assertOk()->json('data.url');
    $csv = test()->get($link)->assertSuccessful()->streamedContent();
    expect($csv)->toContain('line,problem,store_code,sku,selling_price')->toContain("{$one->code},{$curd->sku},81");
});

it('lets a line for one store win over its city, and refuses the same line twice', function (): void {
    [$one, $two] = [priceStore(), priceStore()];
    $code = $one->city()->value('code');
    [$milk, $curd] = [packOf(), packOf(name: 'Curd')];
    $staff = storeStaff('admin');

    $id = priceFile($staff, ["{$code},{$milk->sku},45,,", "{$two->code},{$milk->sku},44,,", "{$one->code},{$curd->sku},40,,", "{$one->code},{$curd->sku},41,,"]);
    $staff->postJson(PRICE_FILES."/{$id}/start")->assertOk();

    expect(storePrice($one, $milk)->price_paise)->toBe(4500)->and(storePrice($two, $milk)->price_paise)->toBe(4400)->and(storePrice($one, $curd))->toBeNull();
});

it('gives prices back to the rule, and leaves an unchanged download alone', function (): void {
    $store = priceStore();
    [$milk, $curd] = [packOf(5000), packOf(8000, name: 'Curd')];
    $staff = storeStaff('admin');
    $staff->postJson(RULES, ruleBody())->assertCreated();
    setPrice($staff, $store, $milk, 4900);

    // Our own download, sent back as it is, changes nothing.
    $lines = explode("\n", trim($staff->get(PRICES.'/download')->assertOk()->getContent()));
    $same = priceFile($staff, array_slice($lines, 1), trim($lines[0], "\u{FEFF}\r"));
    $staff->getJson(PRICE_FILES."/{$same}")->assertJsonPath('data.counts.change', 0)->assertJsonPath('data.counts.unchanged', 2)->assertJsonPath('data.counts.left_out', 0);
    $staff->postJson(PRICE_FILES."/{$same}/start")->assertStatus(409)->assertJsonPath('code', 'PRICE_FILE_NOTHING_TO_DO');

    $id = priceFile($staff, ["{$store->code},{$milk->sku},[rule],,"]);
    $staff->postJson(PRICE_FILES."/{$id}/start")->assertOk();
    expect(storePrice($store, $milk)->only(['price_paise']))->toBe(['price_paise' => 4500])->and(storePrice($store, $milk)->origin->value)->toBe('rule')
        ->and(storePrice($store, $curd)->origin->value)->toBe('rule');
});

it('asks before it saves prices below cost or far from the price of today', function (): void {
    $store = priceStore();
    [$milk, $curd] = [packOf(), packOf(name: 'Curd')];
    $staff = storeStaff('admin');
    setPrice($staff, $store, $milk, 4500);

    $id = priceFile($staff, ["{$store->code},{$milk->sku},4.50,,", "{$store->code},{$curd->sku},40,42,"]);
    expect($staff->getJson(PRICE_FILES."/{$id}/rows?show=look_again")->assertOk()->json('data.*.look_again'))->toBe(['unusual', 'below_cost']);
    $staff->postJson(PRICE_FILES."/{$id}/start")->assertStatus(409)->assertJsonPath('code', 'PRICE_FILE_NEEDS_CONFIRMATION')->assertJsonPath('look_again', 2);
    $staff->postJson(PRICE_FILES."/{$id}/start", ['confirm_look_again' => true])->assertOk();
    expect(storePrice($store, $milk)->price_paise)->toBe(450);
});

it('leaves out a price that somebody changed after the check', function (): void {
    $store = priceStore();
    [$milk, $curd] = [packOf(), packOf(name: 'Curd')];
    $staff = storeStaff('admin', name: 'Asha Rao');
    $id = priceFile($staff, ["{$store->code},{$milk->sku},45,,", "{$store->code},{$curd->sku},45,,"]);
    setPrice($staff, $store, $milk, 4700);

    $staff->postJson(PRICE_FILES."/{$id}/start")->assertOk();

    $staff->getJson(PRICE_FILES."/{$id}")->assertJsonPath('data.counts.saved', 1)->assertJsonPath('data.counts.left_out', 1)->assertJsonPath('data.has_error_file', true);
    expect($staff->getJson(PRICE_FILES."/{$id}/rows?show=problems")->json('data.0.problem'))->toBe('Asha Rao changed this price after the check')
        ->and(storePrice($store, $milk)->price_paise)->toBe(4700)->and(storePrice($store, $curd)->price_paise)->toBe(4500);
});

it('goes on after a stop without changing a price twice', function (): void {
    config(['pricing.work_seconds' => 0]);
    $store = priceStore();
    $size = packOf();
    $staff = storeStaff('admin');
    $id = priceFile($staff, ["{$store->code},{$size->sku},45,,"]);
    Queue::fake([RunPriceFile::class]);
    $staff->postJson(PRICE_FILES."/{$id}/start")->assertOk()->assertJsonPath('data.status', 'running');
    // A second click changes nothing.
    $staff->postJson(PRICE_FILES."/{$id}/start")->assertOk();
    $staff->postJson(PRICE_FILES."/{$id}/stop")->assertOk()->assertJsonPath('data.status', 'stopped');
    $run = fn () => app()->call([new RunPriceFile($id), 'handle']);
    $run();
    expect(StorePrice::query()->count())->toBe(0);

    $staff->postJson(PRICE_FILES."/{$id}/start")->assertOk();
    foreach (range(1, 3) as $ignored) {
        $run();
    }
    $staff->getJson(PRICE_FILES."/{$id}")->assertJsonPath('data.status', 'done');
    expect(PriceChange::query()->count())->toBe(1);
    $staff->postJson(PRICE_FILES."/{$id}/stop")->assertStatus(409)->assertJsonPath('code', 'PRICE_FILE_WRONG_STATUS');
});

it('saves neither prices nor lines of a part when the event can not be saved', function (): void {
    $store = priceStore();
    $size = packOf();
    $staff = storeStaff('admin');
    $id = priceFile($staff, ["{$store->code},{$size->sku},45,,"]);
    Queue::fake([RunPriceFile::class]);
    $staff->postJson(PRICE_FILES."/{$id}/start")->assertOk();
    DB::unprepared("create function pg_temp.no_event() returns trigger language plpgsql as \$\$ begin raise exception 'outbox down'; end \$\$;
        create trigger no_event before insert on ".(new OutboxMessage)->getTable().' for each row execute function pg_temp.no_event()');

    expect(fn () => app()->call([new RunPriceFile($id), 'handle']))->toThrow(QueryException::class, 'outbox down');
    expect(StorePrice::query()->count())->toBe(0)->and(PriceChange::query()->count())->toBe(0)->and(PriceFileRow::query()->sole()->status->value)->toBe('checked');
});

it('only takes stores of the scope of the staff member', function (): void {
    $mine = priceStore();
    $theirs = priceStore(City::factory()->live()->create(['code' => 'DEL']));
    $size = packOf();
    $head = storeStaff('city_head', 'city', [$mine->city_id]);
    $id = priceFile($head, ["{$theirs->code},{$size->sku},45,,", "DEL,{$size->sku},45,,", "{$mine->code},{$size->sku},45,,"]);
    $head->postJson(PRICE_FILES."/{$id}/start")->assertOk();
    expect(StorePrice::query()->pluck('store_id')->all())->toBe([$mine->id])
        ->and($head->getJson(PRICE_FILES."/{$id}/rows?show=problems")->json('data.*.problem'))->toBe(array_fill(0, 2, 'No store or city of yours has this code'));
});

it('refuses files it can not read', function (string $contents, string $message): void {
    $staff = storeStaff('admin');
    $upload = $staff->postJson(PRICE_FILES, ['file_name' => 'prices.csv', 'size_bytes' => 100])->assertCreated()->json('data');
    test()->call('PUT', $upload['url'], content: $contents)->assertSuccessful();
    expect(storeErrors($staff->postJson(PRICE_FILES."/{$upload['id']}/check"))['file'])->toContain($message);
})->with([
    'no lines' => ["store_code,sku,selling_price\n", 'has no prices'],
    'no column' => ["store_code,sku\nBLR-01,A-1\n", 'selling_price'],
    'not text' => ["\x00\x01\x02\xff\xfe,", ''],
]);

it('cleans up old files and wakes up lost work', function (): void {
    $store = priceStore();
    $size = packOf();
    $staff = storeStaff('admin');
    $old = priceFile($staff, ["{$store->code},{$size->sku},45,,"]);
    $staff->postJson(PRICE_FILES."/{$old}/start")->assertOk();
    $lost = priceFile($staff, ["{$store->code},{$size->sku},44,,"]);
    PriceFile::query()->whereKey($lost)->toBase()->update(['status' => 'running', 'started_at' => now(), 'worked_at' => now()->subHour()]);
    $unsent = $staff->postJson(PRICE_FILES, ['file_name' => 'prices.csv', 'size_bytes' => 100])->assertCreated()->json('data.id');

    $this->artisan('pricing:clean-up')->assertSuccessful();
    expect(storePrice($store, $size)->price_paise)->toBe(4400);

    $this->travel(31)->days();
    $this->artisan('pricing:clean-up')->assertSuccessful();
    expect(PriceFile::query()->find($unsent))->toBeNull()->and(PriceFile::query()->findOrFail($old)->has_file)->toBeFalse()->and(PriceFileRow::query()->count())->toBe(0);
    $this->travel(60)->days();
    $this->artisan('pricing:clean-up')->assertSuccessful();
    expect(PriceFile::query()->count())->toBe(0)->and(PriceChange::query()->count())->toBe(2);
});

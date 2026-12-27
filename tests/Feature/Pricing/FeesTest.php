<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Pricing\Application\Fees\FindFees;
use App\Modules\Pricing\Domain\Models\FeeConfig;
use App\Modules\Pricing\Domain\Models\SettingChange;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/*
 * KAN-442: delivery fee, small cart fee and handling fee.
 */

require_once __DIR__.'/../../Support/fees.php';

uses(RefreshDatabase::class);

it('needs the permission of each action', function (): void {
    $calls = [['GET', FEES], ['GET', FEES.'/places'], ['GET', FEES.'/history?kind=delivery'], ['PUT', FEES.'/delivery'], ['PUT', FEES.'/charges'], ['POST', FEES.'/remove-own']];
    foreach ($calls as [$method, $url]) {
        $this->json($method, $url)->assertUnauthorized();
    }
    $viewer = storeStaff(['pricing.fees.view']);
    foreach ($calls as $i => [$method, $url]) {
        expect($viewer->json($method, $url)->status() === 403)->toBe($i > 2, "{$method} {$url}");
    }
    $viewer->getJson(FEES)->assertJsonPath('data.may_edit', false);
    $other = storeStaff(['pricing.rules.view', 'finance.commission.view']);
    foreach ($calls as [$method, $url]) {
        $other->json($method, $url)->assertForbidden();
    }
});

it('starts with the default fees', function (): void {
    storeStaff('admin')->getJson(FEES)->assertOk()
        ->assertJsonPath('data.scope_type', 'all')->assertJsonPath('data.may_edit', true)->assertJsonPath('data.gst_percent', 18)
        ->assertJsonPath('data.delivery.own', true)->assertJsonPath('data.delivery.version', 1)->assertJsonPath('data.delivery.changed_by_name', null)
        ->assertJsonPath('data.delivery.without_own', null)
        ->assertJsonPath('data.delivery.fees', ['slabs' => [['from_paise' => 0, 'fee_paise' => 2500], ['from_paise' => 9900, 'fee_paise' => 1500]], 'free_from_paise' => 19900])
        ->assertJsonPath('data.charges.fees', ['small_cart_on' => true, 'small_cart_below_paise' => 9900, 'small_cart_fee_paise' => 2000, 'handling_on' => true, 'handling_fee_paise' => 500]);
    storeStaff('admin')->getJson(FEES.'/history?kind=charges')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.changed_by_name', null)->assertJsonPath('data.0.charges_before', null)->assertJsonPath('data.0.charges_after.handling_fee_paise', 500)->assertJsonPath('data.0.delivery_after', null);
});

it('lets the store win over the city, and the city over the default', function (): void {
    [$one, $two] = [priceStore(), priceStore()];
    $saket = priceStore(delhi());
    $city = priceCity();
    $staff = storeStaff('admin', name: 'Asha Rao');

    $staff->getJson(FEES."?scope_type=store&scope_id={$one->id}")->assertOk()
        ->assertJsonPath('data.delivery.own', false)->assertJsonPath('data.delivery.from_scope_type', 'all')->assertJsonPath('data.delivery.version', 0);
    $staff->putJson(FEES.'/delivery', deliveryBody($city, 0, 3000))->assertOk()
        ->assertJsonPath('data.name', 'Bengaluru')->assertJsonPath('data.delivery.own', true)->assertJsonPath('data.delivery.version', 1)->assertJsonPath('data.delivery.changed_by_name', 'Asha Rao')
        ->assertJsonPath('data.delivery.without_own.free_from_paise', 19900)
        // The other set still comes from the default.
        ->assertJsonPath('data.charges.own', false);
    $staff->putJson(FEES.'/delivery', deliveryBody($one, 0, 2000, ['free_from_paise' => null]))->assertOk()
        ->assertJsonPath('data.code', 'BLR-01')->assertJsonPath('data.delivery.fees.free_from_paise', null)
        ->assertJsonPath('data.delivery.without_own.slabs.0.fee_paise', 3000);

    $fee = fn ($store, $city): int => app(FindFees::class)($store?->id, $city->id)->delivery->slabs[0]['fee_paise'];
    expect($fee($one, $city))->toBe(2000)->and($fee($two, $city))->toBe(3000)->and($fee(null, $city))->toBe(3000)->and($fee($saket, delhi()))->toBe(2500);

    $places = $staff->getJson(FEES.'/places')->assertOk()->json('data');
    expect(array_map(fn (array $place): array => [$place['code'], $place['delivery']['from_scope_type'], $place['delivery']['own'], $place['delivery']['fees']['slabs'][0]['fee_paise']], $places))->toBe([
        [null, 'all', true, 2500], ['BLR', 'city', true, 3000], ['BLR-01', 'store', true, 2000], ['BLR-02', 'city', false, 3000], ['DEL', 'all', false, 2500], ['DEL-01', 'all', false, 2500],
    ]);

    // Without its own fees the store follows the city again.
    $staff->postJson(FEES.'/remove-own', ['kind' => 'delivery', ...feePlace($one), 'version' => 1, 'note' => 'First month is over'])->assertOk()
        ->assertJsonPath('data.delivery.own', false)->assertJsonPath('data.delivery.from_scope_type', 'city')->assertJsonPath('data.delivery.version', 0);
    expect($fee($one, $city))->toBe(3000);
});

it('writes a history line and an audit entry with the staff member for every change', function (): void {
    $store = priceStore();
    $staff = storeStaff('admin', name: 'Asha Rao');
    $staff->putJson(FEES.'/charges', chargesBody($store, 0, ['handling_fee_paise' => 700, 'note' => 'Glass bottles']))->assertOk();
    $staff->putJson(FEES.'/charges', chargesBody($store, 1, ['handling_on' => false, 'handling_fee_paise' => 700]))->assertOk()->assertJsonPath('data.charges.version', 2)
        // Off, but the amount is kept.
        ->assertJsonPath('data.charges.fees.handling_on', false)->assertJsonPath('data.charges.fees.handling_fee_paise', 700);
    // The same again changes nothing.
    $staff->putJson(FEES.'/charges', chargesBody($store, 2, ['handling_on' => false, 'handling_fee_paise' => 700]))->assertOk()->assertJsonPath('data.charges.version', 2);
    $staff->postJson(FEES.'/remove-own', ['kind' => 'charges', ...feePlace($store), 'version' => 2])->assertOk();

    $lines = $staff->getJson(FEES."/history?kind=charges&scope_type=store&scope_id={$store->id}")->assertOk()->json('data');
    expect(array_column($lines, 'action'))->toBe(['removed', 'changed', 'added'])
        ->and(array_unique(array_column($lines, 'changed_by_name')))->toBe(['Asha Rao'])
        ->and($lines[2]['note'])->toBe('Glass bottles')->and($lines[2]['place_code'])->toBe($store->code)
        // What counted there until then: the default.
        ->and($lines[2]['charges_before']['handling_fee_paise'])->toBe(500)->and($lines[2]['charges_after']['handling_fee_paise'])->toBe(700)
        ->and($lines[0]['charges_after']['handling_on'])->toBeTrue();

    $entries = AuditEntry::query()->where('module', 'pricing')->orderBy('id')->get();
    expect($entries->pluck('action')->all())->toBe(['charges.created', 'charges.updated', 'charges.deleted'])
        ->and($entries->pluck('actor_id')->filter()->unique()->count())->toBe(1)
        ->and($entries->pluck('store_id')->unique()->all())->toBe([$store->id])->and($entries->pluck('city_id')->unique()->all())->toBe([$store->city_id])
        ->and($entries[1]->changes)->toEqual(['handling_on' => ['from' => true, 'to' => false]]);

    // The default of all cities is there for the filter too.
    $staff->getJson(FEES.'/history?kind=charges&scope_type=all')->assertOk()->assertJsonCount(1, 'data');
    $staff->getJson(FEES.'/history?kind=charges&per_page=1')->assertOk()->assertJsonCount(1, 'data');
    $next = $staff->getJson(FEES.'/history?kind=charges&per_page=3')->json('meta.next_cursor');
    $staff->getJson(FEES."/history?kind=charges&per_page=3&cursor={$next}")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.scope_type', 'all');
});

it('saves nothing when somebody else was faster', function (): void {
    $city = priceCity();
    $asha = storeStaff('admin', name: 'Asha Rao');
    $asha->putJson(FEES.'/delivery', deliveryBody(null, 1))->assertOk()->assertJsonPath('data.delivery.version', 2);
    $asha->putJson(FEES.'/delivery', deliveryBody(null, 1, 100))->assertConflict()->assertJsonPath('code', 'SETTING_VERSION_CONFLICT')->assertJsonPath('changed_by', 'Asha Rao');

    $asha->putJson(FEES.'/delivery', deliveryBody($city, 0))->assertOk();
    $asha->putJson(FEES.'/delivery', deliveryBody($city, 0, 100))->assertConflict();
    $remove = fn (int $version) => $asha->postJson(FEES.'/remove-own', ['kind' => 'delivery', ...feePlace($city), 'version' => $version]);
    $remove(2)->assertConflict();
    $remove(1)->assertOk();
    $remove(1)->assertConflict();
    // Removed and added again: the version of before never fits.
    $asha->putJson(FEES.'/delivery', deliveryBody($city, 0))->assertOk()->assertJsonPath('data.delivery.version', 3);
    $asha->putJson(FEES.'/delivery', deliveryBody($city, 1, 100))->assertConflict();
    expect(FeeConfig::query()->where('scope_type', 'city')->sole()->slabs[0]['fee_paise'])->toBe(3000);
});

it('checks the steps and amounts', function (): void {
    $staff = storeStaff('admin');
    $errors = fn (array $fields): array => storeErrors($staff->putJson(FEES.'/delivery', deliveryBody(null, 1, 3000, $fields)));
    $step = fn (mixed $from, mixed $fee): array => ['from_paise' => $from, 'fee_paise' => $fee];

    expect($errors(['slabs' => [$step(0, 2500), $step(9900, 1500), $step(8000, 1000)], 'free_from_paise' => 8000]))->toBe([
        'free_from_paise' => 'Must be more than the last step.', 'slabs.2.from_paise' => 'Must be more than ₹99.00, the step before.',
    ])
        ->and($errors(['slabs' => [$step(100, 2500)]]))->toBe(['slabs.0.from_paise' => 'The first step starts at ₹0.'])
        ->and(array_keys($errors(['slabs' => [$step(0, 20100), $step(1050, 1), $step('x', null)]])))->toEqualCanonicalizing(['slabs.0.fee_paise', 'slabs.1.from_paise', 'slabs.1.fee_paise', 'slabs.2.from_paise', 'slabs.2.fee_paise'])
        ->and($errors(['slabs' => array_map(fn (int $i): array => $step($i * 100, 0), range(0, 5))]))->toBe(['slabs' => 'Use up to 5 steps.'])
        ->and(array_keys($errors(['slabs' => []])))->toBe(['slabs'])
        ->and(array_keys($errors(['slabs' => 'x'])))->toBe(['slabs'])
        ->and(array_keys($errors(['free_from_paise' => 1000100])))->toBe(['free_from_paise'])
        ->and(array_keys($errors(['note' => str_repeat('a', 201)])))->toBe(['note'])
        ->and(array_keys($errors(['scope_type' => 'city'])))->toBe(['scope_id']);

    expect(storeErrors($staff->putJson(FEES.'/charges', chargesBody(null, 1, ['small_cart_below_paise' => 0, 'small_cart_fee_paise' => 25000, 'handling_fee_paise' => 550]))))->toEqualCanonicalizing([
        'small_cart_below_paise' => 'Enter 1 to 1,000, whole rupees.', 'small_cart_fee_paise' => 'Enter 1 to 200, whole rupees.', 'handling_fee_paise' => 'Enter 1 to 50, whole rupees.',
    ]);
    // The default can't be removed.
    storeErrors($staff->postJson(FEES.'/remove-own', ['kind' => 'delivery', 'scope_type' => 'all', 'version' => 1]));
    // Five steps, and free delivery for all with a fee of 0.
    $staff->putJson(FEES.'/delivery', deliveryBody(null, 1, 0, ['slabs' => array_map(fn (int $i): array => $step($i * 100, 0), range(0, 4))]))->assertOk();
    expect(SettingChange::query()->where('subject', 'delivery')->count())->toBe(2);
});

it('lets staff change only their own places', function (): void {
    $city = priceCity();
    [$mine, $other] = [priceStore(), priceStore(delhi())];

    $head = storeStaff('city_head', 'city', [$city->id]);
    $head->getJson(FEES)->assertOk()->assertJsonPath('data.may_edit', false);
    expect($head->getJson(FEES.'/places')->json('data.*.code'))->toBe([null, 'BLR', 'BLR-01']);
    $head->putJson(FEES.'/delivery', deliveryBody(null, 1))->assertForbidden();
    $head->putJson(FEES.'/delivery', deliveryBody($city, 0))->assertOk()->assertJsonPath('data.may_edit', true);
    $head->putJson(FEES.'/charges', chargesBody($mine, 0))->assertOk();
    $head->putJson(FEES.'/delivery', deliveryBody($other, 0))->assertNotFound();
    $head->getJson(FEES."?scope_type=city&scope_id={$other->city_id}")->assertNotFound();
    $head->getJson(FEES."/history?kind=delivery&scope_type=store&scope_id={$other->id}")->assertNotFound();
    storeStaff('admin')->putJson(FEES.'/delivery', deliveryBody($other, 0))->assertOk();
    $head = storeStaff('city_head', 'city', [$city->id]);
    expect($head->getJson(FEES.'/history?kind=delivery')->assertOk()->json('data.*.scope_type'))->toBe(['city', 'all']);

    // One store: the fees of its city can be seen, not changed.
    $manager = storeStaff(['pricing.fees.view', 'pricing.fees.edit'], 'stores', stores: [$mine->id]);
    expect($manager->getJson(FEES.'/places')->json('data.*.may_edit'))->toBe([false, false, true]);
    $manager->putJson(FEES.'/delivery', deliveryBody($city, 1))->assertForbidden();
    $manager->putJson(FEES.'/delivery', deliveryBody($mine, 0))->assertOk();
});

it('gives new bills the new fees at once, from the cache', function (): void {
    $store = priceStore();
    $find = fn (): int => app(FindFees::class)($store->id, $store->city_id)->charges->handlingFeePaise;
    expect($find())->toBe(500);
    DB::enableQueryLog();
    expect($find())->toBe(500)->and(DB::getQueryLog())->toBe([]);

    storeStaff('admin')->putJson(FEES.'/charges', chargesBody(null, 1, ['handling_fee_paise' => 900]))->assertOk();
    expect($find())->toBe(900);

    // A change that is rolled back clears nothing and leaves no line.
    $round = app(Repository::class)->get('pricing.settings.round');
    SettingChange::creating(fn () => throw new RuntimeException('Database is full'));
    storeStaff('admin')->putJson(FEES.'/charges', chargesBody(null, 2, ['handling_fee_paise' => 100]))->assertServerError();
    SettingChange::flushEventListeners();
    expect($find())->toBe(900)->and(app(Repository::class)->get('pricing.settings.round'))->toBe($round)
        ->and(FeeConfig::query()->where('kind', 'charges')->sole()->handling_fee_paise)->toBe(900);
});

it('never changes a line of the history', function (): void {
    SettingChange::query()->firstOrFail()->update(['note' => 'x']);
})->throws(QueryException::class, 'append-only');

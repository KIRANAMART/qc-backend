<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Stores\Application\Timings\AddClosure;
use App\Modules\Stores\Domain\Models\DarkStore;
use App\Modules\Stores\Domain\Models\StoreClosure;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-288: opening hours and holiday closures. "Now" is Monday 21 Dec 2026, 12:00 in India.
 */

require_once __DIR__.'/../../Support/stores.php';

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-21 12:00', 'Asia/Kolkata'));
});

function timingsPath(DarkStore $store, string $rest = 'timings'): string
{
    return "/admin/v1/stores/{$store->id}/{$rest}";
}

/** @param  array<int, array<string, mixed>>  $days  weekday => changes; every other day 06:00 to midnight */
function weekBody(array $days = [], ?int $version = null): array
{
    return ['version' => $version, 'days' => array_map(fn (int $weekday): array => [
        'weekday' => $weekday, 'mode' => 'hours', 'opens_at' => '06:00', 'closes_at' => '00:00', ...($days[$weekday] ?? []),
    ], range(1, 7))];
}

function closed(): array
{
    return ['mode' => 'closed', 'opens_at' => null, 'closes_at' => null];
}

function closureBody(string $from, ?string $to = null, string $name = 'Republic Day'): array
{
    return ['name' => $name, 'starts_on' => $from, 'ends_on' => $to ?? $from];
}

it('saves all seven days together and says what they mean now', function (): void {
    $store = DarkStore::factory()->open()->create();
    $admin = storeStaff('admin');

    $admin->getJson(timingsPath($store))->assertOk()->assertJsonPath('data.hours', null)
        ->assertJsonPath('data.now', null)->assertJsonPath('data.closures', []);

    $admin->putJson(timingsPath($store), weekBody([
        5 => ['mode' => 'all_day', 'opens_at' => null, 'closes_at' => null],
        6 => ['opens_at' => '00:00', 'closes_at' => '00:00'],
        7 => closed(),
    ]))->assertOk()
        ->assertJsonPath('data.hours.version', 1)->assertJsonPath('data.hours.updated_by', 'Ravi Kumar')
        ->assertJsonPath('data.hours.days.0', ['weekday' => 1, 'mode' => 'hours', 'opens_at' => '06:00', 'closes_at' => '00:00'])
        ->assertJsonPath('data.hours.days.4', ['weekday' => 5, 'mode' => 'all_day', 'opens_at' => null, 'closes_at' => null])
        ->assertJsonPath('data.hours.days.5.mode', 'all_day')
        ->assertJsonPath('data.hours.days.6.mode', 'closed')
        ->assertJsonPath('data.now', ['within_hours' => true, 'taking_orders' => true,
            'closes_at' => '2026-12-22T00:00:00+05:30', 'opens_at' => null, 'closure_name' => null]);

    $admin->getJson(timingsPath($store, ''))->assertJsonPath('data.setup', ['service_area' => false, 'timings' => true]);
});

it('takes no orders within the hours while the store is switched off', function (): void {
    $store = DarkStore::factory()->closed()->openDaily()->create();

    storeStaff('admin')->getJson(timingsPath($store))->assertJsonPath('data.now.within_hours', true)
        ->assertJsonPath('data.now.taking_orders', false);
});

it('rejects wrong hours on the row that is wrong', function (array $days, array $errors): void {
    $store = DarkStore::factory()->create();

    expect(storeErrors(storeStaff('admin')->putJson(timingsPath($store), weekBody($days))))->toBe($errors);
    test()->assertDatabaseCount('stores.store_timings', 0);
})->with([
    'closes before it opens' => [[2 => ['opens_at' => '18:00', 'closes_at' => '02:00']], ['days.1.closes_at' => 'Closing time must be after opening time. For the whole night use 24 h.']],
    'closes when it opens' => [[2 => ['opens_at' => '18:00', 'closes_at' => '18:00']], ['days.1.closes_at' => 'Closing time must be after opening time. For the whole night use 24 h.']],
    'no closing time' => [[3 => ['closes_at' => null]], ['days.2.closes_at' => 'Pick a closing time.']],
    'not a quarter hour' => [[1 => ['opens_at' => '06:10']], ['days.0.opens_at' => 'Pick a time in steps of 15 minutes.']],
    '24:00' => [[1 => ['closes_at' => '24:00']], ['days.0.closes_at' => 'Pick a time in steps of 15 minutes.']],
    'never open' => [array_fill(1, 7, ['mode' => 'closed', 'opens_at' => null, 'closes_at' => null]), ['days' => 'At least one day must be open.']],
]);

it('needs every weekday once', function (): void {
    $store = DarkStore::factory()->create();
    $admin = storeStaff('admin');
    $six = weekBody();
    array_pop($six['days']);
    $twice = weekBody();
    $twice['days'][6]['weekday'] = 1;

    expect(storeErrors($admin->putJson(timingsPath($store), $six)))->toBe(['days' => 'Send all seven days.'])
        ->and(array_values(array_unique(storeErrors($admin->putJson(timingsPath($store), $twice)))))
        ->toBe(['Send every weekday once, 1 (Monday) to 7 (Sunday).']);
});

it('refuses hours based on an old version, ignores a save without changes and audits a real one', function (): void {
    $store = DarkStore::factory()->openDaily()->create();
    $admin = storeStaff('admin');

    $admin->putJson(timingsPath($store), weekBody([7 => closed()]))->assertConflict()->assertJsonPath('code', 'TIMINGS_VERSION_CONFLICT');
    $admin->putJson(timingsPath($store), weekBody(version: 1))->assertOk()->assertJsonPath('data.hours.version', 1);
    $admin->putJson(timingsPath($store), weekBody([7 => closed()], 1))->assertOk()->assertJsonPath('data.hours.version', 2);

    $entry = AuditEntry::query()->where('action', 'store.hours_saved')->sole();
    expect($entry->store_id)->toBe($store->id)
        ->and($entry->changes)->toEqual(['sunday' => ['from' => '06:00 to 00:00', 'to' => 'closed']]);
});

it('adds, changes and removes closures, soonest first', function (): void {
    $store = DarkStore::factory()->openDaily()->create();
    $admin = storeStaff('admin');

    $audit = $admin->postJson(timingsPath($store, 'closures'), closureBody('2027-03-30', '2027-03-31', ' Stock  audit '))
        ->assertCreated()->assertJsonPath('data.name', 'Stock audit')->assertJsonPath('data.version', 1)->json('data.id');
    $admin->postJson(timingsPath($store, 'closures'), closureBody('2027-01-26'))->assertCreated()
        ->assertJsonPath('data.starts_on', '2027-01-26')->assertJsonPath('data.ends_on', '2027-01-26');
    expect($admin->getJson(timingsPath($store))->json('data.closures.*.name'))->toBe(['Republic Day', 'Stock audit']);

    $path = timingsPath($store, "closures/{$audit}");
    $admin->patchJson($path, [...closureBody('2027-03-30', '2027-04-01', 'Stock audit'), 'version' => 1])->assertOk()
        ->assertJsonPath('data.ends_on', '2027-04-01')->assertJsonPath('data.version', 2);
    $admin->patchJson($path, [...closureBody('2027-03-30', '2027-04-02', 'Stock audit'), 'version' => 1])->assertConflict()
        ->assertJsonPath('code', 'CLOSURE_VERSION_CONFLICT');
    $admin->deleteJson($path)->assertNoContent();
    $admin->deleteJson($path)->assertNotFound();

    expect(AuditEntry::query()->where('action', 'like', 'store.closure_%')->orderBy('id')->pluck('action')->all())
        ->toBe(['store.closure_added', 'store.closure_added', 'store.closure_updated', 'store.closure_removed'])
        ->and(AuditEntry::query()->where('action', 'store.closure_updated')->sole()->changes)
        ->toEqual(['closure_ends_on' => ['from' => '2027-03-31', 'to' => '2027-04-01']])
        ->and(AuditEntry::query()->where('action', 'store.closure_removed')->sole()->reason)->toBe('Closure: Stock audit');
});

it('rejects wrong closure days', function (array $body, array $errors): void {
    $store = DarkStore::factory()->create();

    expect(storeErrors(storeStaff('admin')->postJson(timingsPath($store, 'closures'), $body)))->toBe($errors);
})->with([
    'short name' => [closureBody('2027-01-26', name: 'R'), ['name' => 'Enter 2 to 40 letters.']],
    'yesterday' => [closureBody('2026-12-20', '2026-12-21'), ['starts_on' => 'Pick a day from today up to 365 days ahead.']],
    'last day first' => [closureBody('2027-01-26', '2027-01-25'), ['ends_on' => 'The last day must be the first day or later.']],
    '31 days' => [closureBody('2027-01-01', '2027-01-31'), ['ends_on' => 'A closure can be at most 30 days long.']],
    'more than a year ahead' => [closureBody('2027-12-22'), ['ends_on' => 'Pick a day from today up to 365 days ahead.', 'starts_on' => 'Pick a day from today up to 365 days ahead.']],
]);

it('takes the edges: today, 365 days ahead and 30 days long', function (): void {
    $store = DarkStore::factory()->create();
    $admin = storeStaff('admin');

    foreach ([['2026-12-21', null], ['2027-12-21', null], ['2027-01-01', '2027-01-30']] as [$from, $to]) {
        $admin->postJson(timingsPath($store, 'closures'), closureBody($from, $to))->assertCreated();
    }
});

it('rejects closures that share a day, but not neighbours or other stores', function (): void {
    $store = DarkStore::factory()->create();
    $admin = storeStaff('admin');
    $add = fn (DarkStore $to, array $body) => $admin->postJson(timingsPath($to, 'closures'), $body);
    $id = $add($store, closureBody('2027-01-26', '2027-01-28'))->assertCreated()->json('data.id');

    expect(storeErrors($add($store, closureBody('2027-01-28', '2027-01-30', 'Repair work'))))
        ->toBe(['starts_on' => 'These days overlap Republic Day, 26 Jan 2027 to 28 Jan 2027. Change the days, or edit that closure.']);
    $add($store, closureBody('2027-01-29', name: 'Repair work'))->assertCreated();
    $add(DarkStore::factory()->create(), closureBody('2027-01-26'))->assertCreated();

    // Its own days are no overlap, those of the other closure are.
    $admin->patchJson(timingsPath($store, "closures/{$id}"), [...closureBody('2027-01-26', '2027-01-27'), 'version' => 1])->assertOk();
    $admin->patchJson(timingsPath($store, "closures/{$id}"), [...closureBody('2027-01-26', '2027-01-29'), 'version' => 2])->assertStatus(400);
});

it('stops at 50 planned closures; past ones do not count', function (): void {
    $store = DarkStore::factory()->create();
    foreach (range(1, AddClosure::MAX_PLANNED) as $i) {
        $day = CarbonImmutable::parse('2026-12-20')->addDays($i * 2)->toDateString();
        StoreClosure::query()->create(['store_id' => $store->id, 'name' => "Day {$i}", 'starts_on' => $day, 'ends_on' => $day]);
    }
    $admin = storeStaff('admin');

    $admin->postJson(timingsPath($store, 'closures'), closureBody('2027-11-01'))->assertConflict()->assertJsonPath('code', 'CLOSURE_LIMIT_REACHED');
    StoreClosure::query()->orderBy('starts_on')->firstOrFail()->update(['starts_on' => '2026-12-20', 'ends_on' => '2026-12-20']);
    $admin->postJson(timingsPath($store, 'closures'), closureBody('2027-11-01'))->assertCreated();
});

it('lets a running closure end sooner but not start another day, and keeps past ones as they were', function (): void {
    $store = DarkStore::factory()->open()->openDaily()->create();
    $running = StoreClosure::query()->create(['store_id' => $store->id, 'name' => 'Repair work', 'starts_on' => '2026-12-19', 'ends_on' => '2026-12-24']);
    $past = StoreClosure::query()->create(['store_id' => $store->id, 'name' => 'Diwali', 'starts_on' => '2026-12-10', 'ends_on' => '2026-12-10']);
    $admin = storeStaff('admin');
    $path = timingsPath($store, "closures/{$running->id}");

    $admin->getJson(timingsPath($store))->assertJsonCount(1, 'data.closures')->assertJsonPath('data.now.closure_name', 'Repair work')
        ->assertJsonPath('data.now.taking_orders', false)->assertJsonPath('data.now.opens_at', '2026-12-25T06:00:00+05:30');

    expect(storeErrors($admin->patchJson($path, [...closureBody('2026-12-18', '2026-12-24', 'Repair work'), 'version' => 1])))->toHaveKey('starts_on');
    $admin->patchJson($path, [...closureBody('2026-12-19', '2026-12-21', 'Repair work'), 'version' => 1])->assertOk();
    $admin->getJson(timingsPath($store))->assertJsonPath('data.now.opens_at', '2026-12-22T06:00:00+05:30');
    $admin->deleteJson($path)->assertNoContent();
    $admin->getJson(timingsPath($store))->assertJsonPath('data.now.taking_orders', true);

    $admin->deleteJson(timingsPath($store, "closures/{$past->id}"))->assertConflict()->assertJsonPath('code', 'CLOSURE_IS_OVER');
    $admin->patchJson(timingsPath($store, "closures/{$past->id}"), [...closureBody('2026-12-10', '2026-12-22', 'Diwali'), 'version' => 1])
        ->assertConflict()->assertJsonPath('code', 'CLOSURE_IS_OVER');
});

it('lets the store manager change timings of their own store only', function (): void {
    $mine = DarkStore::factory()->openDaily()->create();
    $other = DarkStore::factory()->openDaily()->create();
    $closure = StoreClosure::query()->create(['store_id' => $other->id, 'name' => 'Holi', 'starts_on' => '2027-03-22', 'ends_on' => '2027-03-22']);
    $manager = storeStaff('store_manager', 'stores', [$mine->city_id], [$mine->id]);

    $manager->putJson(timingsPath($mine), weekBody([7 => closed()], 1))->assertOk();
    $manager->postJson(timingsPath($mine, 'closures'), closureBody('2027-01-26'))->assertCreated();
    $manager->getJson(timingsPath($other))->assertNotFound();
    $manager->putJson(timingsPath($other), weekBody([7 => closed()], 1))->assertNotFound();
    $manager->deleteJson(timingsPath($other, "closures/{$closure->id}"))->assertNotFound();
    // The closure of another store can't be reached through one's own store.
    $manager->deleteJson(timingsPath($mine, "closures/{$closure->id}"))->assertNotFound();
    expect($closure->fresh())->not->toBeNull();

    storeStaff(['stores.timings.view'])->postJson(timingsPath($mine, 'closures'), closureBody('2027-02-01'))->assertForbidden();
    storeStaff('support')->getJson(timingsPath($mine))->assertForbidden();
});

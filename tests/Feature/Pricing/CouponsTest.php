<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Pricing\Domain\Models\Coupon;
use App\Modules\Pricing\Domain\Models\CouponChange;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/*
 * KAN-443, KAN-477: staff add, change, switch off and delete coupons. "Now" is Monday 28 Dec 2026, 12:00 in India.
 */

require_once __DIR__.'/../../Support/coupons.php';

uses(RefreshDatabase::class);

beforeEach(fn () => $this->travelTo(CarbonImmutable::parse('2026-12-28 12:00', 'Asia/Kolkata')));

it('needs the permission of each action', function (): void {
    $one = COUPONS.'/'.Coupon::factory()->create()->id;
    $calls = [
        ['GET', COUPONS, 'view'], ['GET', COUPONS.'/report', 'view'], ['GET', $one, 'view'], ['GET', "{$one}/history", 'view'], ['GET', "{$one}/uses", 'view'],
        ['POST', COUPONS, 'create'], ['PATCH', $one, 'edit'], ['POST', "{$one}/switch-off", 'edit'], ['POST', "{$one}/switch-on", 'edit'], ['DELETE', $one, 'delete'],
    ];
    foreach ($calls as [$method, $url]) {
        $this->json($method, $url)->assertUnauthorized();
    }
    foreach (['view', 'create', 'edit', 'delete'] as $action) {
        $staff = storeStaff(array_unique(['pricing.coupons.view', "pricing.coupons.{$action}"]));
        foreach ($calls as [$method, $url, $needs]) {
            expect($staff->json($method, $url)->status() === 403)->toBe(! in_array($needs, ['view', $action], true), "{$action}: {$method} {$url}");
        }
    }
    foreach (['finance', 'support'] as $role) {
        storeStaff($role)->getJson(COUPONS)->assertForbidden();
    }
});

it('adds a fixed coupon that is live at once', function (): void {
    $response = storeStaff('admin', name: 'Asha Rao')->postJson(COUPONS, couponBody(['code' => ' save 50', 'total_limit' => 500, 'staff_note' => ' New year ']))->assertCreated();

    $coupon = Coupon::query()->sole();
    $response->assertExactJson(['data' => [
        'id' => $coupon->id, 'code' => 'SAVE50', 'status' => 'live', 'type' => 'flat', 'amount_paise' => 5000, 'percent' => null, 'max_discount_paise' => null,
        'min_order_paise' => 29900, 'starts_at' => '2026-12-28T06:30:00+00:00', 'ends_at' => '2027-01-27T06:30:59+00:00',
        'total_limit' => 500, 'per_customer_limit' => 1, 'used_count' => 0, 'scope_type' => 'all', 'places' => [], 'is_listed' => true, 'staff_note' => 'New year',
        'offer_locked' => false, 'can_change' => true, 'discount_given_paise' => 0, 'changed_by_name' => 'Asha Rao', 'changed_at' => '2026-12-28T06:30:00+00:00', 'version' => 1,
    ]]);
    expect(CouponChange::query()->sole())->action->value->toBe('added')->actor_name->toBe('Asha Rao')->before->toBeNull()->after->toMatchArray(['code' => 'SAVE50', 'total_limit' => 500])
        ->and(lastAudit('coupon.created'))->subject_id->toBe($coupon->id)->changes->toHaveKey('code.to', 'SAVE50');
});

it('adds a percentage coupon for cities or stores', function (): void {
    $store = priceStore();
    $staff = storeStaff('admin');

    $staff->postJson(COUPONS, percentBody(['scope_type' => 'city', 'place_ids' => [delhi()->id, priceCity()->id], 'starts_at' => '2026-12-31T18:30:00.000Z']))->assertCreated()
        ->assertJsonPath('data.status', 'starts_later')->assertJsonPath('data.percent', 20)->assertJsonPath('data.amount_paise', null)->assertJsonPath('data.max_discount_paise', 10000)
        ->assertJsonPath('data.places.*.name', ['Bengaluru', 'Delhi']);
    $staff->postJson(COUPONS, percentBody(['code' => 'STORE1', 'scope_type' => 'store', 'place_ids' => [$store->id]]))->assertCreated()
        ->assertJsonPath('data.places', [['id' => $store->id, 'name' => $store->name, 'code' => 'BLR-01']]);
});

it('checks the form', function (array $fields, string $field): void {
    expect(storeErrors(storeStaff('admin')->postJson(COUPONS, couponBody($fields))))->toHaveKey($field)
        ->and(Coupon::query()->count())->toBe(0);
})->with([
    'short code' => [['code' => 'ABC'], 'code'],
    'code with a sign' => [['code' => 'SAVE-50'], 'code'],
    'no code' => [['code' => null], 'code'],
    'part of a rupee' => [['amount_paise' => 5050], 'amount_paise'],
    'as much as the minimum' => [['amount_paise' => 29900], 'amount_paise'],
    'over 5,000 rupees' => [['amount_paise' => 500100, 'min_order_paise' => 1000000], 'amount_paise'],
    'percent on a fixed coupon' => [['percent' => 10], 'percent'],
    '91 percent' => [['type' => 'percent', 'amount_paise' => null, 'percent' => 91, 'max_discount_paise' => 10000], 'percent'],
    'percent without a maximum' => [['type' => 'percent', 'amount_paise' => null, 'percent' => 10], 'max_discount_paise'],
    'minimum over 50,000' => [['min_order_paise' => 5000100], 'min_order_paise'],
    'started yesterday' => [['starts_at' => '2026-12-27T23:59:00+05:30'], 'starts_at'],
    'no time zone' => [['starts_at' => '2026-12-29 10:00'], 'starts_at'],
    'ends before it starts' => [['starts_at' => '2027-01-05T10:00:00+05:30', 'ends_at' => '2027-01-05T09:59:00+05:30'], 'ends_at'],
    'ended this morning' => [['starts_at' => '2026-12-28T08:00:00+05:30', 'ends_at' => '2026-12-28T10:00:00+05:30'], 'ends_at'],
    'over a year' => [['ends_at' => '2027-12-28T12:01:00+05:30'], 'ends_at'],
    'total 0' => [['total_limit' => 0], 'total_limit'],
    '11 per customer' => [['per_customer_limit' => 11], 'per_customer_limit'],
    'cities missing' => [['scope_type' => 'city'], 'place_ids'],
    'cities empty' => [['scope_type' => 'city', 'place_ids' => []], 'place_ids'],
    'places for all cities' => [['place_ids' => ['01jgaaaaaaaaaaaaaaaaaaaaaa']], 'place_ids'],
    'long note' => [['staff_note' => str_repeat('a', 201)], 'staff_note'],
]);

it('wants the limits, also when there are none', function (): void {
    $body = couponBody();
    unset($body['total_limit'], $body['per_customer_limit']);
    expect(storeErrors(storeStaff('admin')->postJson(COUPONS, $body)))->toHaveKeys(['total_limit', 'per_customer_limit']);
});

it('refuses a code that is taken, but not the same form sent twice', function (): void {
    $staff = storeStaff('admin');
    $first = $staff->postJson(COUPONS, couponBody())->assertCreated()->json('data.id');

    $staff->postJson(COUPONS, couponBody())->assertCreated()->assertJsonPath('data.id', $first);
    expect(storeErrors($staff->postJson(COUPONS, couponBody(['code' => 'save50', 'amount_paise' => 6000]))))->toHaveKey('code')
        ->and(storeErrors(storeStaff('admin')->postJson(COUPONS, couponBody())))->toHaveKey('code')
        ->and(Coupon::query()->count())->toBe(1)->and(CouponChange::query()->count())->toBe(1);
});

it('lists by tab, search and place', function (): void {
    [$blr, $del] = [priceCity(), delhi()];
    $store = priceStore();
    Coupon::factory()->create(['code' => 'EVERY50', 'ends_at' => now()->addDays(9)]);
    Coupon::factory()->in($blr)->create(['code' => 'BLRONLY', 'ends_at' => now()->addDays(3)]);
    Coupon::factory()->at($store)->percent(20, 100000)->create(['code' => 'STORE20']);
    Coupon::factory()->in($del)->create(['code' => 'LATERDEL', 'starts_at' => now()->addDay()]);
    Coupon::factory()->create(['code' => 'OLD1', 'starts_at' => now()->subDays(9), 'ends_at' => now()->subSecond()]);
    Coupon::factory()->create(['code' => 'OFF1', 'switched_off_at' => now()]);
    Coupon::factory()->create(['code' => 'FULL1', 'total_limit' => 2, 'used_count' => 2]);
    $staff = storeStaff('admin');
    $codes = fn (string $query): array => $staff->getJson(COUPONS.$query)->assertOk()->json('data.*.code');

    $staff->getJson(COUPONS)->assertOk()->assertJsonPath('data.*.code', ['BLRONLY', 'EVERY50', 'STORE20'])
        ->assertJsonPath('meta.status_counts', ['live' => 3, 'starts_later' => 1, 'finished' => 3, 'all' => 7])->assertJsonPath('data.0.discount_given_paise', null);
    expect($codes('?status=starts_later'))->toBe(['LATERDEL'])
        ->and($codes('?status=finished'))->toEqualCanonicalizing(['OLD1', 'OFF1', 'FULL1'])->and($codes('?status=finished'))->sequence(fn ($c) => $c, fn ($c) => $c, fn ($c) => $c->toBe('OLD1'))
        ->and(array_slice($codes('?status=all'), 0, 4))->toBe(['BLRONLY', 'EVERY50', 'LATERDEL', 'STORE20'])
        ->and($codes('?search=every'))->toBe(['EVERY50'])->and($codes('?search='.urlencode('20% off')))->toBe(['STORE20'])->and($codes('?search='.urlencode('₹1,000')))->toBe(['STORE20'])
        ->and($codes("?city_id={$blr->id}"))->toBe(['BLRONLY', 'EVERY50', 'STORE20'])
        ->and($codes("?city_id={$del->id}&status=all"))->not->toContain('BLRONLY', 'STORE20')->toContain('LATERDEL', 'EVERY50')
        ->and($codes("?store_id={$store->id}"))->toBe(['BLRONLY', 'EVERY50', 'STORE20'])
        ->and($codes('?per_page=2&page=2'))->toBe(['STORE20']);
});

it('keeps city heads to their own cities', function (): void {
    [$blr, $del] = [priceCity(), delhi()];
    $all = Coupon::factory()->create(['code' => 'ALL50']);
    $own = Coupon::factory()->in($blr)->create(['code' => 'BLR50']);
    $both = Coupon::factory()->in($blr, $del)->create(['code' => 'BOTH50']);
    $other = Coupon::factory()->in($del)->create(['code' => 'DEL50']);
    $head = storeStaff(['pricing.coupons.view', 'pricing.coupons.create', 'pricing.coupons.edit', 'pricing.coupons.delete'], 'city', [$blr->id]);

    expect($head->getJson(COUPONS)->assertOk()->json('data.*.code'))->toEqualCanonicalizing(['ALL50', 'BLR50', 'BOTH50']);
    $head->getJson(COUPONS."/{$own->id}")->assertOk()->assertJsonPath('data.can_change', true);
    foreach ([$all, $both] as $coupon) {
        $head->getJson(COUPONS."/{$coupon->id}")->assertOk()->assertJsonPath('data.can_change', false);
        $head->patchJson(COUPONS."/{$coupon->id}", couponBody(['version' => 1, 'scope_type' => 'city', 'place_ids' => [$blr->id]]))->assertForbidden();
        $head->postJson(COUPONS."/{$coupon->id}/switch-off")->assertForbidden();
        $head->deleteJson(COUPONS."/{$coupon->id}")->assertForbidden();
    }
    foreach (['', '/history', '/uses'] as $page) {
        $head->getJson(COUPONS."/{$other->id}{$page}")->assertNotFound();
    }
    $head->postJson(COUPONS."/{$other->id}/switch-off")->assertNotFound();
    $head->getJson(COUPONS."?city_id={$del->id}")->assertNotFound();

    $head->postJson(COUPONS, couponBody())->assertForbidden();
    $head->postJson(COUPONS, couponBody(['scope_type' => 'city', 'place_ids' => [$blr->id]]))->assertCreated();
    expect($head->postJson(COUPONS, couponBody(['code' => 'NEXT50', 'scope_type' => 'city', 'place_ids' => [$blr->id, $del->id]]))->status())->toBeIn([400, 403, 404])
        ->and(Coupon::query()->where('code', 'NEXT50')->exists())->toBeFalse();
});

it('changes a coupon, and tells who was faster', function (): void {
    $staff = storeStaff('admin', name: 'Asha Rao');
    $url = COUPONS.'/'.$staff->postJson(COUPONS, couponBody())->json('data.id');

    $staff->patchJson($url, couponBody(['version' => 1, 'code' => 'SAVE60', 'amount_paise' => 6000, 'total_limit' => 10, 'change_note' => 'More budget']))->assertOk()
        ->assertJsonPath('data.code', 'SAVE60')->assertJsonPath('data.version', 2)->assertJsonPath('data.total_limit', 10);
    $staff->patchJson($url, couponBody(['version' => 1]))->assertConflict()->assertJsonPath('code', 'COUPON_VERSION_CONFLICT')->assertJsonPath('changed_by', 'Asha Rao');
    // Nothing new: no new version and no history line.
    $staff->patchJson($url, couponBody(['version' => 2, 'code' => 'SAVE60', 'amount_paise' => 6000, 'total_limit' => 10]))->assertOk()->assertJsonPath('data.version', 2);
    expect(storeErrors($staff->patchJson($url, couponBody())))->toHaveKey('version');

    Coupon::factory()->create(['code' => 'TAKEN1']);
    expect(storeErrors($staff->patchJson($url, couponBody(['version' => 2, 'code' => 'TAKEN1']))))->toHaveKey('code');

    $staff->getJson("{$url}/history")->assertOk()->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.action', 'changed')->assertJsonPath('data.0.note', 'More budget')->assertJsonPath('data.0.changed_by_name', 'Asha Rao')
        ->assertJsonPath('data.0.before.code', 'SAVE50')->assertJsonPath('data.0.after.code', 'SAVE60')
        ->assertJsonPath('data.1.action', 'added')->assertJsonPath('data.1.before', null)->assertJsonPath('data.1.changed_fields', []);
    expect($staff->getJson("{$url}/history")->json('data.0.changed_fields'))->toEqualCanonicalizing(['code', 'amount_paise', 'total_limit']);
});

it('pages through the history', function (): void {
    $staff = storeStaff('admin');
    $url = COUPONS.'/'.Coupon::factory()->create()->id;
    foreach (['switch-off', 'switch-on', 'switch-off'] as $action) {
        $staff->postJson("{$url}/{$action}")->assertOk();
    }
    $first = $staff->getJson("{$url}/history?per_page=2")->assertOk()->assertJsonCount(2, 'data');
    $staff->getJson("{$url}/history?per_page=2&cursor=".$first->json('meta.next_cursor'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.action', 'switched_off');
});

it('locks the offer after the first use, but not the limits, end, places and note', function (): void {
    $staff = storeStaff('admin');
    $url = COUPONS.'/'.$staff->postJson(COUPONS, couponBody(['total_limit' => 100, 'per_customer_limit' => null]))->json('data.id');
    foreach (range(1, 3) as $i) {
        placeWithCoupon(couponOrder('SAVE50'));
    }
    $staff->getJson($url)->assertJsonPath('data.offer_locked', true)->assertJsonPath('data.used_count', 3)->assertJsonPath('data.discount_given_paise', 15000)->assertJsonPath('data.version', 1);

    foreach ([['code' => 'OTHER1'], ['amount_paise' => 6000], ['min_order_paise' => 19900], ['starts_at' => now()->addDay()->toIso8601String()]] as $change) {
        $staff->patchJson($url, couponBody(['version' => 1, ...$change]))->assertConflict()->assertJsonPath('code', 'COUPON_OFFER_LOCKED');
    }
    expect(storeErrors($staff->patchJson($url, couponBody(['version' => 1, 'total_limit' => 2]))))->toMatchArray(['total_limit' => 'Already used 3 times. Enter 3 or more.']);
    $staff->patchJson($url, couponBody(['version' => 1, 'total_limit' => 3, 'per_customer_limit' => 5, 'is_listed' => false, 'staff_note' => 'Stop', 'ends_at' => now()->addDays(2)->toIso8601String(), 'scope_type' => 'city', 'place_ids' => [priceCity()->id]]))
        ->assertOk()->assertJsonPath('data.status', 'used_up')->assertJsonPath('data.places.0.name', 'Bengaluru');
    $staff->deleteJson($url)->assertConflict()->assertJsonPath('code', 'COUPON_HAS_USES');
});

it('lets an old coupon keep its dates', function (): void {
    $staff = storeStaff('admin');
    $url = COUPONS.'/'.$staff->postJson(COUPONS, $body = couponBody())->json('data.id');
    $this->travel(40)->days();

    $staff = storeStaff('admin');
    $staff->patchJson($url, [...$body, 'version' => 1, 'staff_note' => 'Went well'])->assertOk()->assertJsonPath('data.status', 'ended')->assertJsonPath('data.staff_note', 'Went well');
    expect(storeErrors($staff->patchJson($url, [...$body, 'version' => 2, 'ends_at' => now()->subDay()->toIso8601String()])))->toHaveKey('ends_at');
    $staff->patchJson($url, [...$body, 'version' => 2, 'ends_at' => now()->addDay()->toIso8601String()])->assertOk()->assertJsonPath('data.status', 'live');
});

it('switches off and on again', function (): void {
    $staff = storeStaff('admin');
    $coupon = Coupon::factory()->create(['total_limit' => 5]);
    $url = COUPONS."/{$coupon->id}";

    $staff->postJson("{$url}/switch-off", ['note' => 'Budget is gone'])->assertOk()->assertJsonPath('data.status', 'switched_off')->assertJsonPath('data.version', 2);
    // Once more changes nothing.
    $staff->postJson("{$url}/switch-off")->assertOk()->assertJsonPath('data.version', 2);
    $staff->postJson("{$url}/switch-on")->assertOk()->assertJsonPath('data.status', 'live')->assertJsonPath('data.version', 3);
    expect(CouponChange::query()->orderBy('id')->get()->map(fn (CouponChange $change): array => [$change->action->value, $change->note])->all())->toBe([['switched_off', 'Budget is gone'], ['switched_on', null]])
        ->and(lastAudit('coupon.switched_off')->subject_id)->toBe($coupon->id);

    $coupon->refresh()->update(['switched_off_at' => now(), 'used_count' => 5]);
    $staff->postJson("{$url}/switch-on")->assertConflict()->assertJsonPath('code', 'COUPON_LIMIT_REACHED');
    $coupon->update(['ends_at' => now()->subHour()]);
    $staff->postJson("{$url}/switch-on")->assertConflict()->assertJsonPath('code', 'COUPON_ENDED');
});

it('deletes a coupon that nobody used, and frees its code', function (): void {
    $staff = storeStaff('admin');
    $url = COUPONS.'/'.$staff->postJson(COUPONS, couponBody(['scope_type' => 'city', 'place_ids' => [priceCity()->id]]))->json('data.id');

    $staff->deleteJson($url)->assertNoContent();
    $staff->getJson($url)->assertNotFound();
    $staff->deleteJson($url)->assertNotFound();
    $staff->postJson(COUPONS, couponBody())->assertCreated();
    expect(CouponChange::query()->where('action', 'deleted')->sole()->after)->toBeNull()
        ->and(AuditEntry::query()->where('action', 'coupon.deleted')->count())->toBe(1);
});

it('keeps the history as it is', function (string $sql): void {
    storeStaff('admin')->postJson(COUPONS, couponBody())->assertCreated();
    expect(fn () => DB::transaction(fn () => DB::statement($sql)))->toThrow(QueryException::class);
})->with(["update pricing.coupon_history set note = 'x'", 'delete from pricing.coupon_history']);

it('answers 404 for an id that is none', function (): void {
    storeStaff('admin')->getJson(COUPONS.'/nothing')->assertNotFound();
    storeStaff('admin')->patchJson(COUPONS.'/01jgaaaaaaaaaaaaaaaaaaaaaa', couponBody(['version' => 1]))->assertNotFound();
});

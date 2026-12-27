<?php

declare(strict_types=1);

use App\Modules\Pricing\Contracts\Cod\FindsCashOnDelivery;
use App\Modules\Stores\Domain\Models\City;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-442: cash on delivery.
 */

require_once __DIR__.'/../../Support/fees.php';

uses(RefreshDatabase::class);

function cod(bool $enabled, int $rupees, int $version, array $fields = []): array
{
    return ['enabled' => $enabled, 'max_order_paise' => $rupees * 100, 'version' => $version, ...$fields];
}

it('needs the permission of each action', function (): void {
    $city = COD.'/cities/'.priceCity()->id;
    $calls = [['GET', COD], ['GET', COD.'/history'], ['PUT', COD.'/default'], ['PUT', $city], ['POST', "{$city}/remove"]];
    foreach ($calls as [$method, $url]) {
        $this->json($method, $url)->assertUnauthorized();
    }
    $viewer = storeStaff(['pricing.fees.view']);
    foreach ($calls as $i => [$method, $url]) {
        expect($viewer->json($method, $url)->status())->toBe($i > 1 ? 403 : 200, "{$method} {$url}");
    }
});

it('is on up to ₹2,000 everywhere, and a city can differ', function (): void {
    [$blr, $del] = [priceCity(), delhi()];
    City::factory()->create(['name' => 'Pune', 'code' => 'PNQ']);
    priceStore();
    priceStore();
    $staff = storeStaff('admin', name: 'Asha Rao');
    $in = fn (City $city): array => (array) app(FindsCashOnDelivery::class)->inCity($city->id);
    expect($in($blr))->toBe(['enabled' => true, 'maxOrderPaise' => 200000]);

    $staff->putJson(COD."/cities/{$blr->id}", cod(true, 3000, 0, ['note' => 'Asked by the city head']))->assertOk()
        ->assertJsonPath('data.city_name', 'Bengaluru')->assertJsonPath('data.own', true)->assertJsonPath('data.max_order_paise', 300000)->assertJsonPath('data.version', 1);
    $staff->putJson(COD.'/default', cod(true, 2500, 1))->assertOk()->assertJsonPath('data.city_id', null)->assertJsonPath('data.version', 2);
    expect($in($blr)['maxOrderPaise'])->toBe(300000)->and($in($del)['maxOrderPaise'])->toBe(250000);

    $rows = $staff->getJson(COD)->assertOk()->json('data');
    expect(array_map(fn (array $row): array => [$row['city_name'], $row['city_live'], $row['stores'], $row['own'], $row['max_order_paise'], $row['version']], $rows))->toBe([
        [null, null, null, true, 250000, 2], ['Bengaluru', true, 2, true, 300000, 1], ['Delhi', true, 0, false, 250000, 0], ['Pune', false, 0, false, 250000, 0],
    ]);

    $staff->putJson(COD."/cities/{$blr->id}", cod(true, 4000, 0))->assertConflict()->assertJsonPath('code', 'SETTING_VERSION_CONFLICT');
    $staff->postJson(COD."/cities/{$blr->id}/remove", ['version' => 1])->assertOk()->assertJsonPath('data.own', false)->assertJsonPath('data.max_order_paise', 250000);
    expect($in($blr)['maxOrderPaise'])->toBe(250000);

    $lines = $staff->getJson(COD."/history?city_id={$blr->id}")->assertOk()->json('data');
    expect(array_column($lines, 'action'))->toBe(['removed', 'added'])->and($lines[1]['note'])->toBe('Asked by the city head')
        ->and($lines[1]['before'])->toEqual(['enabled' => true, 'max_order_paise' => 200000])->and($lines[1]['after'])->toEqual(['enabled' => true, 'max_order_paise' => 300000])
        ->and($lines[1]['changed_by_name'])->toBe('Asha Rao');
    $staff->getJson(COD.'/history')->assertOk()->assertJsonCount(4, 'data');
    expect(lastAudit('cod.updated')->changes)->toEqual(['max_order_paise' => ['from' => 200000, 'to' => 250000]])
        ->and(lastAudit('cod.deleted')->city_id)->toBe($blr->id);
});

it('goes off only where customers can pay online', function (): void {
    $city = COD.'/cities/'.priceCity()->id;
    $staff = storeStaff('admin');
    $staff->getJson(COD)->assertJsonPath('data.0.may_switch_off', false);
    $staff->putJson(COD.'/default', cod(false, 2000, 1))->assertConflict()->assertJsonPath('code', 'COD_NEEDS_ONLINE_PAYMENT');
    $staff->putJson($city, cod(false, 2000, 0))->assertConflict()->assertJsonPath('code', 'COD_NEEDS_ONLINE_PAYMENT');

    onlinePaymentIsLive();
    $staff->putJson($city, cod(true, 3000, 0))->assertOk()->assertJsonPath('data.may_switch_off', true);
    $staff->putJson(COD.'/default', cod(false, 2000, 1))->assertOk()->assertJsonPath('data.enabled', false)->assertJsonPath('data.max_order_paise', 200000);
    expect(app(FindsCashOnDelivery::class)->inCity(delhi()->id)->allows(100))->toBeFalse();

    // Back to a default that is off is switching off too.
    onlinePaymentIsLive(false);
    $staff->postJson("{$city}/remove", ['version' => 1])->assertConflict()->assertJsonPath('code', 'COD_NEEDS_ONLINE_PAYMENT');
    // On again is always possible.
    $staff->putJson(COD.'/default', cod(true, 2000, 2))->assertOk();
    $staff->postJson("{$city}/remove", ['version' => 1])->assertOk();
});

it('lets a city head change only the own city', function (): void {
    [$mine, $other] = [priceCity(), delhi()];
    $head = storeStaff('city_head', 'city', [$mine->id]);
    expect($head->getJson(COD)->assertOk()->json('data.*.may_edit'))->toBe([false, true]);
    $head->putJson(COD.'/default', cod(true, 2500, 1))->assertForbidden();
    $head->putJson(COD."/cities/{$mine->id}", cod(true, 2500, 0))->assertOk();
    $head->putJson(COD."/cities/{$other->id}", cod(true, 2500, 0))->assertNotFound();
    $head->getJson(COD."/history?city_id={$other->id}")->assertNotFound();

    $manager = storeStaff(['pricing.fees.view', 'pricing.fees.edit'], 'stores', stores: [priceStore()->id]);
    $manager->putJson(COD."/cities/{$mine->id}", cod(true, 100, 1))->assertForbidden();
});

it('checks the limit', function (): void {
    $staff = storeStaff('admin');
    foreach ([99, 50001, 100.5] as $rupees) {
        expect(storeErrors($staff->putJson(COD.'/default', ['enabled' => true, 'max_order_paise' => (int) ($rupees * 100), 'version' => 1])))->toBe(['max_order_paise' => 'Enter 100 to 50,000, whole rupees.']);
    }
    $staff->putJson(COD.'/default', cod(true, 50000, 1))->assertOk();
});

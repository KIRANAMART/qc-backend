<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\TaxClass;
use App\Modules\Identity\Domain\Models\AuditEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-403 (CAT-B1.2): tax classes under /admin/v1/catalog/tax-classes. Codes and rates here are only examples.
 */

require_once __DIR__.'/../../Support/catalog.php';

uses(RefreshDatabase::class);

const TAX_CLASSES = '/admin/v1/catalog/tax-classes';

function taxBody(array $overrides = []): array
{
    return ['name' => 'Biscuits', 'hsn_code' => '1905', 'gst_rate' => 5, 'note' => null, ...$overrides];
}

it('lists tax classes with search, rate filter, sort and the rates to pick from', function (): void {
    $biscuits = TaxClass::factory()->create(['name' => 'Biscuits', 'hsn_code' => '1905', 'gst_rate' => 5]);
    TaxClass::factory()->create(['name' => 'bread', 'hsn_code' => '1905', 'gst_rate' => 0]);
    TaxClass::factory()->create(['name' => 'Aerated drinks', 'hsn_code' => '220210', 'gst_rate' => 40]);
    catalogProducts([$biscuits->id => 88]);
    $admin = catalogStaff();
    $names = fn (string $query): array => $admin->getJson(TAX_CLASSES.'?'.$query)->assertOk()->json('data.*.name');

    $admin->getJson(TAX_CLASSES)->assertOk()->assertJsonPath('meta.total', 3)->assertJsonPath('meta.gst_rates', [0, 5, 18, 40])->assertJsonPath('data.1.products', 88);
    expect($names(''))->toBe(['Aerated drinks', 'Biscuits', 'bread'])
        ->and($names('search=1905'))->toBe(['Biscuits', 'bread'])
        ->and($names('search=2202+10'))->toBe(['Aerated drinks'])
        ->and($names('search=905'))->toBe([])
        ->and($names('search=BREAD'))->toBe(['bread'])
        ->and($names('gst_rate=0'))->toBe(['bread'])
        ->and($names('sort=hsn_code&direction=desc'))->toBe(['Aerated drinks', 'Biscuits', 'bread'])
        ->and($names('per_page=1&page=3'))->toBe(['bread']);
});

it('creates, shows, updates and deletes a tax class, each with an audit entry', function (): void {
    $admin = catalogStaff();
    $id = $admin->postJson(TAX_CLASSES, taxBody(['name' => ' Aerated  drinks', 'hsn_code' => '2202 10', 'gst_rate' => 18, 'note' => ' ']))->assertCreated()
        ->assertJsonPath('data.name', 'Aerated drinks')->assertJsonPath('data.hsn_code', '220210')
        ->assertJsonPath('data.gst_rate', 18)->assertJsonPath('data.note', null)->json('data.id');
    catalogProducts([$id => 36]);

    $admin->patchJson(TAX_CLASSES."/{$id}", taxBody(['name' => 'Aerated drinks', 'hsn_code' => '220210', 'gst_rate' => 40, 'version' => 1]))->assertOk()
        ->assertJsonPath('data.gst_rate', 40)->assertJsonPath('data.version', 2);
    expect(AuditEntry::query()->where('action', 'tax_class.updated')->sole()->changes)->toEqual([
        'gst_rate' => ['from' => 18, 'to' => 40], 'products_affected' => ['from' => null, 'to' => 36],
    ]);

    $admin->deleteJson(TAX_CLASSES."/{$id}")->assertConflict()->assertJsonPath('code', 'TAX_CLASS_IN_USE')->assertJsonPath('products', 36);
    catalogProducts([]);
    $admin->deleteJson(TAX_CLASSES."/{$id}")->assertNoContent();
    $admin->getJson(TAX_CLASSES."/{$id}")->assertNotFound();
    expect(AuditEntry::query()->where('action', 'tax_class.deleted')->count())->toBe(1);
});

it('checks every field', function (array $overrides, string $field, string $message): void {
    expect(catalogErrors(catalogStaff()->postJson(TAX_CLASSES, taxBody($overrides))))->toBe([$field => $message])
        ->and(TaxClass::query()->count())->toBe(0);
})->with([
    'short name' => [['name' => 'B'], 'name', 'Enter 2 to 60 letters.'],
    'five digits' => [['hsn_code' => '19051'], 'hsn_code', 'Use 4, 6 or 8 digits.'],
    'letters' => [['hsn_code' => '19AB'], 'hsn_code', 'Use 4, 6 or 8 digits.'],
    'no rate' => [['gst_rate' => null], 'gst_rate', 'Pick a rate.'],
    'old rate' => [['gst_rate' => 12], 'gst_rate', 'Pick a rate.'],
    'long note' => [['note' => str_repeat('a', 121)], 'note', 'Use up to 120 letters.'],
]);

it('allows one code with two rates, but not the same pair or name twice', function (): void {
    $biscuits = TaxClass::factory()->create(['name' => 'Biscuits', 'hsn_code' => '1905', 'gst_rate' => 5]);
    $admin = catalogStaff();

    expect(catalogErrors($admin->postJson(TAX_CLASSES, taxBody(['name' => 'Cookies']))))->toBe(['hsn_code' => '1905 with 5% is already there: Biscuits.'])
        ->and(catalogErrors($admin->postJson(TAX_CLASSES, taxBody(['name' => 'BISCUITS', 'gst_rate' => 18]))))->toBe(['name' => 'There is already a tax class called Biscuits.']);
    $admin->postJson(TAX_CLASSES, taxBody(['name' => 'Bread', 'gst_rate' => 0]))->assertCreated();

    // Its own code and name are no conflict.
    $admin->patchJson(TAX_CLASSES."/{$biscuits->id}", taxBody(['note' => 'Checked', 'version' => 1]))->assertOk();
    $admin->patchJson(TAX_CLASSES."/{$biscuits->id}", taxBody(['note' => 'Again', 'version' => 1]))->assertConflict()->assertJsonPath('code', 'TAX_CLASS_VERSION_CONFLICT');
});

it('keeps a class editable after its rate left the list', function (): void {
    $old = TaxClass::factory()->create(['name' => 'Old', 'hsn_code' => '1905', 'gst_rate' => 12]);
    $admin = catalogStaff();

    $admin->patchJson(TAX_CLASSES."/{$old->id}", taxBody(['name' => 'Old goods', 'gst_rate' => 12, 'version' => 1]))->assertOk();
    config(['catalog.gst_rates' => [0.0, 7.5]]);
    $admin->patchJson(TAX_CLASSES."/{$old->id}", taxBody(['name' => 'New goods', 'gst_rate' => 7.5, 'version' => 2]))->assertOk()->assertJsonPath('data.gst_rate', 7.5);
});

<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Inventory\Domain\IndianDay;
use App\Modules\Inventory\Domain\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-501 / KAN-531: suppliers.
 */

require_once __DIR__.'/../../Support/purchasing.php';

uses(RefreshDatabase::class);

it('creates a supplier and shows it in the list and on its page', function (): void {
    $staff = stockStaff('admin', name: 'Asha Rao');
    $id = $staff->postJson(SUPPLIERS, supplierBody())->assertCreated()
        ->assertJsonPath('data.name', 'Fresh Dairy Traders')->assertJsonPath('data.phone', '+919845012345')->assertJsonPath('data.gstin', TEST_GSTIN)
        ->assertJsonPath('data.fssai.state', 'valid')->assertJsonPath('data.drug_licence', null)->assertJsonPath('data.cities.0.name', 'Bengaluru')
        ->assertJsonPath('data.active', true)->assertJsonPath('data.updated_by_name', 'Asha Rao')
        ->json('data.id');

    $staff->getJson(SUPPLIERS."/{$id}")->assertOk()->assertJsonPath('data.supplier.id', $id)->assertJsonPath('data.came_in_percent', null)->assertJsonPath('data.last_products', []);
    $number = Supplier::query()->findOrFail($id)->displayNumber();
    foreach (['dairy', TEST_GSTIN, $number, '012345'] as $words) {
        $staff->getJson(SUPPLIERS.'?search='.$words)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);
    }
    $staff->getJson(SUPPLIERS.'?search=nobody')->assertOk()->assertJsonCount(0, 'data');
    $staff->getJson(SUPPLIERS.'?status=switched_off')->assertOk()->assertJsonCount(0, 'data');
    $staff->getJson(SUPPLIERS.'?city_id='.otherCity()->id)->assertOk()->assertJsonCount(0, 'data');
    expect(AuditEntry::query()->where('action', 'supplier.created')->count())->toBe(1);
});

it('checks the form', function (array $fields, string $field): void {
    expect(catalogErrors(stockStaff('admin')->postJson(SUPPLIERS, supplierBody($fields))))->toHaveKey($field);
    expect(Supplier::query()->count())->toBe(0);
})->with([
    'wrong check digit' => [['gstin' => '29ABCDE1234F1Z5'], 'gstin'],
    'food without licence' => [['fssai_number' => null], 'fssai_number'],
    'medicines without licence' => [['sells' => ['medicines']], 'drug_licence_number'],
    'landline' => [['phone' => '0801234567'], 'phone'],
    'payment days' => [['payment_days' => 10], 'payment_days'],
    'no city' => [['city_ids' => []], 'city_ids'],
    'unknown city' => [['city_ids' => ['01KCXNKN0WN000000000000000']], 'city_ids'],
]);

it('has each GSTIN once, and says who has it', function (): void {
    $staff = stockStaff('admin');
    $first = supplier($staff);
    $staff->postJson(SUPPLIERS, supplierBody(['name' => 'Another']))->assertConflict()->assertJsonPath('code', 'SUPPLIER_EXISTS')->assertJsonPath('supplier.id', $first);
    supplier($staff, ['name' => 'Small farm', 'gstin' => null]);
    supplier($staff, ['name' => 'Another farm', 'gstin' => null]);
});

it('changes a supplier only as long as nobody else did', function (): void {
    $staff = stockStaff('admin', name: 'Asha Rao');
    $id = supplier($staff);
    $staff->putJson(SUPPLIERS."/{$id}", supplierBody(['name' => 'Fresh Dairy', 'version' => 1, 'fssai_until' => IndianDay::in(-1)]))->assertOk()
        ->assertJsonPath('data.name', 'Fresh Dairy')->assertJsonPath('data.version', 2)->assertJsonPath('data.fssai.state', 'ended');
    $staff->putJson(SUPPLIERS."/{$id}", supplierBody(['version' => 1]))->assertConflict()->assertJsonPath('code', 'SUPPLIER_VERSION_CONFLICT')->assertJsonPath('changed_by', 'Asha Rao');
});

it('switches off and on, and deletes only one without orders', function (): void {
    $staff = stockStaff('admin');
    [$id, $store] = [supplier($staff), priceStore()];
    $staff->postJson(SUPPLIERS."/{$id}/switch-off")->assertOk()->assertJsonPath('data.active', false);
    $staff->getJson(SUPPLIERS.'?status=switched_off')->assertJsonCount(1, 'data');
    expect(catalogErrors($staff->postJson(ORDERS_TO_SUPPLIERS, orderBody($store, $id, []))))->toHaveKey('supplier_id');
    $staff->postJson(SUPPLIERS."/{$id}/switch-on")->assertOk()->assertJsonPath('data.active', true);
    draftOrder($staff, $store, $id, []);
    $staff->deleteJson(SUPPLIERS."/{$id}")->assertConflict()->assertJsonPath('code', 'SUPPLIER_HAS_ORDERS');

    $unused = supplier($staff, ['gstin' => null]);
    $staff->deleteJson(SUPPLIERS."/{$unused}")->assertNoContent();
    $staff->getJson(SUPPLIERS."/{$unused}")->assertNotFound();
});

it('shows staff of a city their suppliers, and keeps the other cities of a shared one', function (): void {
    [$here, $there] = [priceCity(), otherCity()];
    $all = stockStaff('admin');
    $both = supplier($all, ['city_ids' => [$here->id, $there->id]]);
    $away = supplier($all, ['gstin' => null, 'city_ids' => [$there->id]]);
    $head = stockStaff('city_head', $here);

    $head->getJson(SUPPLIERS)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $both);
    $head->getJson(SUPPLIERS."/{$away}")->assertNotFound();
    $head->putJson(SUPPLIERS."/{$both}", supplierBody(['name' => 'New name', 'version' => 1]))->assertOk();
    $all->getJson(SUPPLIERS."/{$both}")->assertJsonPath('data.supplier.name', 'New name')->assertJsonCount(2, 'data.supplier.cities');
});

it('is for those who may', function (): void {
    $id = supplier(stockStaff('admin'));
    $manager = stockStaff('store_manager', priceStore());
    $manager->getJson(SUPPLIERS."/{$id}")->assertOk();
    $manager->postJson(SUPPLIERS, supplierBody(['gstin' => null]))->assertForbidden();
    $manager->postJson(SUPPLIERS."/{$id}/switch-off")->assertForbidden();
    $manager->deleteJson(SUPPLIERS."/{$id}")->assertForbidden();
    stockStaff(['inventory.overview.view'])->getJson(SUPPLIERS)->assertForbidden();
    test()->flushHeaders();
    app('auth')->forgetGuards();
    $this->getJson(SUPPLIERS)->assertUnauthorized();
});

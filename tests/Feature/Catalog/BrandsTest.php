<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Identity\Domain\Models\AuditEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-403 (CAT-B1.2): brands under /admin/v1/catalog/brands.
 */

require_once __DIR__.'/../../Support/catalog.php';

uses(RefreshDatabase::class);

const BRANDS = '/admin/v1/catalog/brands';

function brandBody(array $overrides = []): array
{
    return ['name' => 'Britannia', 'price_rule' => 'up_to_mrp', 'max_discount_percent' => null, 'registered' => false, 'status' => 'active', ...$overrides];
}

it('lists brands A to Z with search, filters, sort and product counts', function (): void {
    $amul = Brand::factory()->create(['name' => 'Amul', 'registered_at' => now(), 'updated_at' => now()->subDays(3)]);
    Brand::factory()->create(['name' => 'britannia', 'status' => 'hidden', 'updated_at' => now()->subDay()]);
    Brand::factory()->create(['name' => 'Nandini', 'updated_at' => now()->subDays(2)]);
    catalogProducts([$amul->id => 64]);
    $admin = catalogStaff();
    $names = fn (string $query): array => $admin->getJson(BRANDS.'?'.$query)->assertOk()->json('data.*.name');

    $admin->getJson(BRANDS)->assertOk()->assertJsonPath('meta.total', 3)->assertJsonPath('data.0.products', 64)->assertJsonPath('data.1.products', 0);
    expect($names(''))->toBe(['Amul', 'britannia', 'Nandini'])
        ->and($names('search=AN'))->toBe(['britannia', 'Nandini'])
        ->and($names('search=%25'))->toBe([])
        ->and($names('status=hidden'))->toBe(['britannia'])
        ->and($names('registered=yes'))->toBe(['Amul'])
        ->and($names('registered=no'))->toBe(['britannia', 'Nandini'])
        ->and($names('direction=desc'))->toBe(['Nandini', 'britannia', 'Amul'])
        ->and($names('sort=updated_at&direction=desc'))->toBe(['britannia', 'Nandini', 'Amul'])
        ->and($names('per_page=2&page=2'))->toBe(['Nandini'])
        ->and(array_keys(catalogErrors($admin->getJson(BRANDS.'?status=x&registered=maybe&sort=id'))))->toEqualCanonicalizing(['status', 'registered', 'sort']);
});

it('creates, shows, updates and deletes a brand, each with an audit entry', function (): void {
    $admin = catalogStaff('admin', ['name' => 'Ravi Kumar']);

    $brand = $admin->postJson(BRANDS, brandBody(['price_rule' => 'max_discount', 'max_discount_percent' => 10, 'registered' => true]))->assertCreated()
        ->assertJsonPath('data.price_rule', 'max_discount')->assertJsonPath('data.max_discount_percent', 10)
        ->assertJsonPath('data.registered', true)->assertJsonPath('data.registered_by', 'Ravi Kumar')->json('data');
    $path = BRANDS."/{$brand['id']}";
    $admin->getJson($path)->assertOk()->assertJsonPath('data.name', 'Britannia');

    $admin->patchJson($path, brandBody(['price_rule' => 'mrp_only', 'version' => 1]))->assertOk()
        ->assertJsonPath('data.max_discount_percent', null)->assertJsonPath('data.version', 2)
        ->assertJsonPath('data.registered', false)->assertJsonPath('data.registered_by', null)->assertJsonPath('data.registered_at', null);
    // Nothing changed: no new version.
    $admin->patchJson($path, brandBody(['price_rule' => 'mrp_only', 'version' => 2]))->assertOk()->assertJsonPath('data.version', 2);

    $admin->deleteJson($path)->assertNoContent();
    $admin->getJson($path)->assertNotFound();

    expect(AuditEntry::query()->where('subject_id', $brand['id'])->orderBy('id')->pluck('action')->all())->toBe(['brand.created', 'brand.updated', 'brand.deleted'])
        ->and(AuditEntry::query()->where('action', 'brand.updated')->sole()->changes)->toEqual([
            'price_rule' => ['from' => 'max_discount', 'to' => 'mrp_only'],
            'max_discount_percent' => ['from' => 10, 'to' => null],
            'registered' => ['from' => true, 'to' => false],
        ]);
    // A deleted brand gives its name back.
    $admin->postJson(BRANDS, brandBody())->assertCreated();
});

it('remembers the first "registered" tick when only other fields change', function (): void {
    $brand = Brand::factory()->create(['name' => 'Amul', 'registered_at' => '2026-12-01 10:00:00', 'registered_by_name' => 'Sana Qureshi']);

    catalogStaff()->patchJson(BRANDS."/{$brand->id}", brandBody(['name' => 'Amul India', 'registered' => true, 'version' => 1]))->assertOk()
        ->assertJsonPath('data.registered_by', 'Sana Qureshi')->assertJsonPath('data.registered_at', '2026-12-01T10:00:00+00:00');
});

it('checks every field', function (array $overrides, string $field, string $message): void {
    expect(catalogErrors(catalogStaff()->postJson(BRANDS, brandBody($overrides))))->toBe([$field => $message])
        ->and(Brand::query()->count())->toBe(0);
})->with([
    'short name' => [['name' => 'K'], 'name', 'Enter 2 to 60 letters.'],
    'unknown rule' => [['price_rule' => 'free'], 'price_rule', 'Pick a selling price rule.'],
    'limit missing' => [['price_rule' => 'max_discount'], 'max_discount_percent', 'Enter 1 to 90.'],
    'limit too high' => [['price_rule' => 'max_discount', 'max_discount_percent' => 91], 'max_discount_percent', 'Enter 1 to 90.'],
    'limit zero' => [['price_rule' => 'max_discount', 'max_discount_percent' => 0], 'max_discount_percent', 'Enter 1 to 90.'],
    'limit not whole' => [['price_rule' => 'max_discount', 'max_discount_percent' => 7.5], 'max_discount_percent', 'Enter 1 to 90.'],
    'limit without the rule' => [['max_discount_percent' => 10], 'max_discount_percent', 'Only the rule "Discount up to a limit" has a highest discount.'],
]);

it('sees the same name behind capitals, spaces and dots', function (string $name): void {
    Brand::factory()->create(['name' => 'Dr. Oetker']);
    $other = Brand::factory()->create(['name' => 'Amul']);
    $admin = catalogStaff();

    expect(catalogErrors($admin->postJson(BRANDS, brandBody(['name' => $name]))))->toBe(['name' => 'Dr. Oetker is already in the list.'])
        ->and(catalogErrors($admin->patchJson(BRANDS."/{$other->id}", brandBody(['name' => $name, 'version' => 1]))))->toHaveKey('name');
})->with(['dr oetker', 'DROETKER', 'D.r. Oet ker']);

it('refuses a delete while products use the brand and an edit that started from an old version', function (): void {
    $brand = Brand::factory()->create(['name' => 'Amul']);
    catalogProducts([$brand->id => 64]);
    $admin = catalogStaff('admin', ['name' => 'Ravi Kumar']);

    $admin->deleteJson(BRANDS."/{$brand->id}")->assertConflict()->assertJsonPath('code', 'BRAND_IN_USE')->assertJsonPath('products', 64);
    $admin->patchJson(BRANDS."/{$brand->id}", brandBody(['name' => 'Amul 1', 'version' => 1]))->assertOk();
    $admin->patchJson(BRANDS."/{$brand->id}", brandBody(['name' => 'Amul 2', 'version' => 1]))->assertConflict()
        ->assertJsonPath('code', 'BRAND_VERSION_CONFLICT')->assertJsonPath('changed_by', 'Ravi Kumar');
});

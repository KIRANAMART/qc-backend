<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\TaxClass;
use Illuminate\Foundation\Testing\RefreshDatabase;

/*
 * KAN-403 (CAT-B1.2): who may use brands, attributes and tax classes. Categories are in CategoriesTest.
 */

require_once __DIR__.'/../../Support/catalog.php';

uses(RefreshDatabase::class);

dataset('masters', [
    'brands' => ['brands', Brand::class],
    'attributes' => ['attributes', Attribute::class],
    'tax classes' => ['tax-classes', TaxClass::class],
]);

it('needs a signed-in staff member with the permission', function (string $resource, string $model): void {
    $record = $model::factory()->create();
    $path = "/admin/v1/catalog/{$resource}";
    $calls = [['GET', $path], ['POST', $path], ['GET', "{$path}/{$record->id}"], ['PATCH', "{$path}/{$record->id}"], ['DELETE', "{$path}/{$record->id}"]];

    foreach ($calls as [$method, $url]) {
        $this->json($method, $url)->assertUnauthorized();
    }
    $support = catalogStaff('support');
    foreach ($calls as [$method, $url]) {
        $support->json($method, $url)->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
    }
})->with('masters');

it('lets a city role look but not change', function (string $resource, string $model): void {
    $record = $model::factory()->create();
    $path = "/admin/v1/catalog/{$resource}";
    $staff = catalogCityStaff();

    $staff->getJson($path)->assertOk();
    $staff->getJson("{$path}/{$record->id}")->assertOk();
    foreach ([['POST', $path], ['PATCH', "{$path}/{$record->id}"], ['DELETE', "{$path}/{$record->id}"]] as [$method, $url]) {
        $staff->json($method, $url)->assertForbidden()->assertJsonPath('detail', 'Only staff with access to all cities can change the catalog.');
    }
    expect($record->fresh()->trashed())->toBeFalse();
})->with('masters');

<?php

declare(strict_types=1);

use App\Http\Api\ApiGroup;
use App\Http\Api\RouteConvention;
use Illuminate\Support\Facades\Route;

/*
 * KAN-72 AC 3: the route convention (docs/api-conventions.md) is enforced here.
 * Every route under /{app}/v1 is checked: prefix, kebab-case segments, route name,
 * middleware group, controller (no closures) and the module's own URL prefix.
 */

it('has no API route that breaks the convention', function (): void {
    $convention = RouteConvention::fromConfig();
    $violations = [];

    foreach (Route::getRoutes()->getRoutes() as $route) {
        array_push($violations, ...$convention->violations($route));
    }

    expect($violations)->toBe([]);
});

it('gives every module its own, unique, kebab-case URL prefixes', function (): void {
    /** @var array<string, list<string>> $modules */
    $modules = config('api.modules');
    $prefixes = [...array_merge(...array_values($modules)), ...config('api.reserved_prefixes')];

    expect($prefixes)->toEqual(array_values(array_unique($prefixes)));

    foreach ($prefixes as $prefix) {
        expect($prefix)->toMatch('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/');
    }

    $moduleDirs = array_map('basename', glob(app_path('Modules/*'), GLOB_ONLYDIR) ?: []);
    sort($moduleDirs);
    $configured = array_keys($modules);
    sort($configured);

    expect($configured)->toBe($moduleDirs);
});

it('only allows module route files named after an API group', function (): void {
    $allowed = array_map(fn (ApiGroup $group): string => $group->moduleRouteFileName(), ApiGroup::cases());

    $wrong = array_filter(
        glob(app_path('Modules/*/Http/routes/*')) ?: [],
        fn (string $file): bool => ! in_array(basename($file), $allowed, true),
    );

    expect($wrong)->toBe([]);
});

it('reports routes that break the rules', function (): void {
    $convention = RouteConvention::fromConfig();
    $orders = 'App\Modules\Orders\Http\Controllers\CancelOrderController@__invoke';

    $good = Route::middleware('admin.v1')->post('admin/v1/orders/{order}/cancel', $orders)->name('admin.v1.orders.cancel');
    $camel = Route::middleware('admin.v1')->get('admin/v1/orders/missingItems', $orders)->name('admin.v1.orders.missing');
    $foreign = Route::middleware('admin.v1')->get('admin/v1/catalog/products', $orders)->name('admin.v1.catalog.products.index');
    $noGroup = Route::get('admin/v1/orders', $orders)->name('admin.v1.orders.index');
    $badName = Route::middleware('admin.v1')->get('admin/v1/orders/export', $orders)->name('orders.export');
    $noVersion = Route::middleware('admin.v1')->get('admin/orders', $orders)->name('admin.v1.orders.legacy');
    $closure = Route::middleware('vendor.v1')->get('vendor/v1/stray', fn (): string => 'x')->name('vendor.v1.stray');

    expect($convention->violations($good))->toBe([])
        ->and($convention->violations($camel))->toHaveCount(1)
        ->and($convention->violations($camel)[0])->toContain('kebab-case')
        ->and($convention->violations($foreign)[0])->toContain('module Orders may only use prefixes [orders]')
        ->and($convention->violations($noGroup)[0])->toContain('middleware group "admin.v1"')
        ->and($convention->violations($badName)[0])->toContain('route name must start with "admin.v1."')
        ->and($convention->violations($noVersion)[0])->toContain('must start with /admin/v1/')
        ->and(implode("\n", $convention->violations($closure)))
        ->toContain('use a controller, not a closure')
        ->toContain('"stray" is not a group route');
});

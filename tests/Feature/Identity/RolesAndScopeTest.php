<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;
use Database\Factories\StaffUserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/*
 * KAN-160 (IAM-B3): roles, permission matrix, access scope and the real permission resolver.
 * The migration seeds the permission catalog and the 6 system roles, so tests use real roles.
 */

uses(RefreshDatabase::class);

const DELHI = '01KCITYDELH00000000000000A';
const PUNE = '01KCITYPUNE00000000000000B';

function role(string $code): Role
{
    return Role::query()->where('code', $code)->firstOrFail();
}

/** A staff user with these roles and scope. */
function staffWith(array $roles, string $level = 'platform', array $cities = [], array $stores = [], array $attributes = []): StaffUser
{
    $user = StaffUser::factory()->create([
        'scope_level' => $level, 'scope_city_ids' => $cities, 'scope_store_ids' => $stores, ...$attributes,
    ]);
    $user->roles()->attach(array_map(fn (string $code): string => role($code)->id, $roles));

    return $user;
}

/** Requests as this token (the staff guard caches the user inside one test, so reset it). */
function api(string $token): TestCase
{
    app('auth')->forgetGuards();

    return test()->withToken($token);
}

function tokenFor(StaffUser $user): string
{
    return test()->postJson('/admin/v1/auth/login', ['identifier' => $user->email, 'password' => StaffUserFactory::PASSWORD])
        ->assertOk()->json('data.access_token');
}

// ---- Permission seed (IAM-B3.1) --------------------------------------------------------------

it('seeds the permission catalog and the 6 protected system roles', function (): void {
    expect(Role::query()->where('is_system', true)->orderBy('code')->pluck('code')->all())
        ->toBe(['admin', 'city_head', 'finance', 'store_manager', 'super_admin', 'support']);

    $token = tokenFor(staffWith(['super_admin']));
    $response = api($token)->getJson('/admin/v1/access/permissions')->assertOk();

    expect(array_column($response->json('data'), 'key'))->toHaveCount(14)
        ->and($response->json('data.1.entries.3.permissions'))
        ->toBe(['orders.cancel.view', 'orders.cancel.create', 'orders.cancel.edit', 'orders.cancel.delete', 'orders.cancel.approve']);

    $this->artisan('identity:sync-access')->assertSuccessful();
    expect(Role::query()->count())->toBe(6);
});

it('returns the permissions the admin web checks from /auth/me', function (): void {
    $token = tokenFor(staffWith(['store_manager'], 'stores', [DELHI], ['S1']));

    $me = api($token)->getJson('/admin/v1/auth/me')->assertOk();

    expect($me->json('data.roles'))->toBe(['store_manager'])
        ->and($me->json('data.permissions'))->toContain('orders.list.view', 'orders.list', 'inventory.inward', 'account.*')
        ->not->toContain('orders.cancel', 'catalog.products', 'inventory.inward.approve')
        ->and($me->json('data.scope'))->toBe(['level' => 'stores', 'city_ids' => [DELHI], 'store_ids' => ['S1']]);

    $nobody = tokenFor(StaffUser::factory()->create());
    expect(api($nobody)->getJson('/admin/v1/auth/me')->json('data.permissions'))->toBe([]);
});

// ---- Roles CRUD (IAM-B3.2) -------------------------------------------------------------------

it('creates, shows, updates and deletes a custom role with implied view and audit', function (): void {
    $token = tokenFor(staffWith(['super_admin']));

    $id = api($token)->postJson('/admin/v1/access/roles', [
        'name' => 'Catalog manager', 'scope_level' => 'platform', 'permissions' => ['catalog.products.edit'],
    ])->assertCreated()
        ->assertJsonPath('data.code', 'catalog_manager')
        ->assertJsonPath('data.is_system', false)
        ->assertJsonPath('data.permissions', ['catalog.products.view', 'catalog.products.edit'])
        ->json('data.id');

    api($token)->getJson('/admin/v1/access/roles')->assertOk()
        ->assertJsonCount(7, 'data')->assertJsonPath('data.6.name', 'Catalog manager')->assertJsonPath('data.6.users_count', 0);

    api($token)->patchJson("/admin/v1/access/roles/{$id}", [
        'name' => 'Catalog lead', 'scope_level' => 'city', 'permissions' => ['catalog.brands.create'],
    ])->assertOk()->assertJsonPath('data.permissions', ['catalog.brands.view', 'catalog.brands.create']);

    api($token)->postJson('/admin/v1/access/roles', ['name' => 'catalog LEAD', 'scope_level' => 'city', 'permissions' => []])
        ->assertStatus(400);

    api($token)->deleteJson("/admin/v1/access/roles/{$id}")->assertNoContent();
    expect(AuditEntry::query()->where('subject_id', $id)->pluck('action')->all())
        ->toBe(['role.created', 'role.updated', 'role.deleted']);
});

it('never changes or deletes a system role', function (): void {
    $token = tokenFor(staffWith(['super_admin']));
    $cityHead = role('city_head');

    api($token)->deleteJson("/admin/v1/access/roles/{$cityHead->id}")
        ->assertStatus(409)->assertJsonPath('code', 'SYSTEM_ROLE_READ_ONLY');
    api($token)->patchJson("/admin/v1/access/roles/{$cityHead->id}", ['name' => 'Xy', 'scope_level' => 'city', 'permissions' => []])
        ->assertStatus(409)->assertJsonPath('code', 'SYSTEM_ROLE_READ_ONLY');

    expect(Role::query()->whereKey($cityHead->id)->exists())->toBeTrue();
});

it('does not delete a role in use or let anyone grant what they do not hold', function (): void {
    $super = tokenFor(staffWith(['super_admin']));
    $custom = api($super)->postJson('/admin/v1/access/roles', ['name' => 'Packers lead', 'scope_level' => 'stores', 'permissions' => ['inventory.inward.create']])
        ->json('data.id');
    staffWith([])->roles()->attach($custom);

    api($super)->deleteJson("/admin/v1/access/roles/{$custom}")->assertStatus(409)->assertJsonPath('code', 'ROLE_IN_USE');

    // An admin may create roles? No: admin lacks access.roles.create.
    $admin = tokenFor(staffWith(['admin']));
    api($admin)->postJson('/admin/v1/access/roles', ['name' => 'Xy', 'scope_level' => 'city', 'permissions' => []])
        ->assertForbidden();

    // A custom role manager can't put permissions into a role that they don't hold.
    $manager = api($super)->postJson('/admin/v1/access/roles', ['name' => 'Role manager', 'scope_level' => 'platform',
        'permissions' => ['access.roles.create', 'catalog.products.view']])->json('data.id');
    $roleManager = staffWith([]);
    $roleManager->roles()->attach($manager);
    $token = tokenFor($roleManager);
    api($token)->postJson('/admin/v1/access/roles', ['name' => 'Yz', 'scope_level' => 'platform', 'permissions' => ['finance.refunds.approve']])
        ->assertForbidden()->assertJsonPath('code', 'PERMISSION_NOT_HELD');
    api($token)->postJson('/admin/v1/access/roles', ['name' => 'Yz', 'scope_level' => 'platform', 'permissions' => ['catalog.products.view']])
        ->assertCreated();
});

// ---- Assign roles and scope (IAM-B3.3) -------------------------------------------------------

it('assigns roles and scope to a staff user, applied on the next request', function (): void {
    $token = tokenFor(staffWith(['super_admin']));
    $user = StaffUser::factory()->create();
    $userToken = tokenFor($user);
    api($userToken)->getJson('/admin/v1/access/users')->assertForbidden();

    api($token)->putJson("/admin/v1/access/users/{$user->id}/access", [
        'role_ids' => [role('city_head')->id], 'scope' => ['level' => 'city', 'city_ids' => [DELHI]],
    ])->assertOk()
        ->assertJsonPath('data.roles.0.code', 'city_head')
        ->assertJsonPath('data.scope', ['level' => 'city', 'city_ids' => [DELHI], 'store_ids' => []]);

    api($userToken)->getJson('/admin/v1/access/users')->assertOk();
    expect(AuditEntry::query()->where('action', 'staff_user.access_changed')->first()?->changes['roles'])
        ->toEqual(['from' => [], 'to' => ['city_head']]);
});

it('validates the scope against the roles and the shape of the scope', function (): void {
    $token = tokenFor(staffWith(['super_admin']));
    $user = StaffUser::factory()->create();

    api($token)->putJson("/admin/v1/access/users/{$user->id}/access", [
        'role_ids' => [role('store_manager')->id], 'scope' => ['level' => 'platform'],
    ])->assertStatus(409)->assertJsonPath('code', 'SCOPE_WIDER_THAN_ROLE');

    api($token)->putJson("/admin/v1/access/users/{$user->id}/access", [
        'role_ids' => [role('store_manager')->id], 'scope' => ['level' => 'stores', 'city_ids' => [DELHI, PUNE], 'store_ids' => ['S1']],
    ])->assertStatus(400)->assertJsonPath('errors.0.field', 'scope.city_ids');

    api($token)->putJson("/admin/v1/access/users/{$user->id}/access", [
        'role_ids' => [], 'scope' => ['level' => 'city'],
    ])->assertStatus(400);
});

it('stops self changes and keeps the last active super admin', function (): void {
    $super = staffWith(['super_admin']);
    $token = tokenFor($super);

    api($token)->putJson("/admin/v1/access/users/{$super->id}/access", ['role_ids' => [], 'scope' => ['level' => 'platform']])
        ->assertStatus(409)->assertJsonPath('code', 'CANNOT_EDIT_OWN_ACCESS');

    $admin = staffWith(['admin']);
    $adminToken = tokenFor($admin);
    api($adminToken)->postJson("/admin/v1/access/users/{$super->id}/deactivate", ['reason' => 'Left the company'])
        ->assertStatus(409)->assertJsonPath('code', 'LAST_SUPER_ADMIN');
    api($adminToken)->putJson("/admin/v1/access/users/{$super->id}/access", ['role_ids' => [role('admin')->id], 'scope' => ['level' => 'platform']])
        ->assertStatus(409)->assertJsonPath('code', 'LAST_SUPER_ADMIN');

    // With a second super admin the first one can step down; an admin can't hand out super admin.
    api($adminToken)->putJson("/admin/v1/access/users/{$admin->id}/access", ['role_ids' => [role('super_admin')->id], 'scope' => ['level' => 'platform']])
        ->assertStatus(409);
    $other = StaffUser::factory()->create();
    api($adminToken)->putJson("/admin/v1/access/users/{$other->id}/access", ['role_ids' => [role('super_admin')->id], 'scope' => ['level' => 'platform']])
        ->assertForbidden()->assertJsonPath('code', 'PERMISSION_NOT_HELD');
    api($token)->putJson("/admin/v1/access/users/{$other->id}/access", ['role_ids' => [role('super_admin')->id], 'scope' => ['level' => 'platform']])
        ->assertOk();
    api($adminToken)->postJson("/admin/v1/access/users/{$super->id}/deactivate", ['reason' => 'Left the company'])
        ->assertOk();
});

// ---- Scope on endpoints (IAM-B3.4) -----------------------------------------------------------

it('shows a city head only the staff of their city', function (): void {
    $cityHead = staffWith(['city_head'], 'city', [DELHI]);
    $token = tokenFor($cityHead);

    $delhiManager = staffWith(['store_manager'], 'stores', [DELHI], ['S1'], ['name' => 'Delhi Store Manager']);
    $puneManager = staffWith(['store_manager'], 'stores', [PUNE], ['S9'], ['name' => 'Pune Store Manager']);
    $platformAdmin = staffWith(['admin'], attributes: ['name' => 'Platform Admin']);

    $names = array_column(api($token)->getJson('/admin/v1/access/users?per_page=100')->assertOk()->json('data'), 'name');
    expect($names)->toContain('Delhi Store Manager', $cityHead->name)->not->toContain('Pune Store Manager', 'Platform Admin');

    api($token)->getJson("/admin/v1/access/users/{$delhiManager->id}")->assertOk();
    api($token)->getJson("/admin/v1/access/users/{$puneManager->id}")->assertNotFound()->assertJsonPath('code', 'NOT_FOUND');
    api($token)->postJson("/admin/v1/access/users/{$platformAdmin->id}/deactivate", ['reason' => 'x'])->assertNotFound();

    // Filter by role.
    api($token)->getJson('/admin/v1/access/users?role_id='.role('store_manager')->id)
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Delhi Store Manager');
});

it('lets a city head invite and assign only inside their city and below their level', function (): void {
    Notification::fake();
    $token = tokenFor(staffWith(['city_head'], 'city', [DELHI]));

    // No scope given: the new user gets the creator's scope.
    api($token)->postJson('/admin/v1/access/users', ['name' => 'New Person', 'email' => 'new@kiranamart.test'])
        ->assertCreated()->assertJsonPath('data.scope.level', 'city')->assertJsonPath('data.scope.city_ids', [DELHI]);

    api($token)->postJson('/admin/v1/access/users', [
        'name' => 'Store Person', 'email' => 'store@kiranamart.test',
        'role_ids' => [role('store_manager')->id], 'scope' => ['level' => 'stores', 'city_ids' => [DELHI], 'store_ids' => ['S1', 'S2']],
    ])->assertCreated()->assertJsonPath('data.roles.0.code', 'store_manager');

    api($token)->postJson('/admin/v1/access/users', [
        'name' => 'Pune Person', 'email' => 'pune@kiranamart.test', 'scope' => ['level' => 'city', 'city_ids' => [PUNE]],
    ])->assertForbidden()->assertJsonPath('code', 'SCOPE_NOT_HELD');

    api($token)->postJson('/admin/v1/access/users', [
        'name' => 'Finance Person', 'email' => 'fin@kiranamart.test', 'role_ids' => [role('finance')->id],
    ])->assertForbidden()->assertJsonPath('code', 'SCOPE_NOT_HELD');

    expect(StaffUser::query()->where('email', 'pune@kiranamart.test')->exists())->toBeFalse();
});

it('protects every admin endpoint with a permission', function (): void {
    $unprotected = collect(Route::getRoutes()->getRoutes())
        // Public: sign-in endpoints and the health probe.
        ->filter(fn (LaravelRoute $route): bool => str_starts_with($route->uri(), 'admin/v1/')
            && ! str_starts_with($route->uri(), 'admin/v1/auth/') && $route->uri() !== 'admin/v1/health')
        ->reject(fn (LaravelRoute $route): bool => collect($route->gatherMiddleware())->contains(fn ($m): bool => is_string($m) && str_starts_with($m, 'staff.permission:')))
        ->map(fn (LaravelRoute $route): string => $route->uri())
        ->values()
        ->all();

    expect($unprotected)->toBe([]);
});

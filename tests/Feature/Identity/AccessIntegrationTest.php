<?php

declare(strict_types=1);

use App\Modules\Identity\Application\Access\PermissionCatalog;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;
use Database\Factories\StaffUserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/*
 * KAN-172 (IAM-I3): roles, permissions and scope end to end.
 *   - the permission seed, the DB and the OpenAPI contract (PermissionCode, shipped in @kiranamart/api-admin
 *     and checked by the admin web's registry test) hold the same codes
 *   - identity:create-staff gives the dev e2e accounts their scope (--city / --store)
 *   - the three e2e roles (super admin, city head, support) at API level, as the admin web sees them
 */

uses(RefreshDatabase::class);

const I3_CITY_A = 'e2e-city-a';
const I3_CITY_B = 'e2e-city-b';

/** A staff user with one system role and a scope. */
function i3Staff(string $role, string $level = 'platform', array $cities = []): StaffUser
{
    $user = StaffUser::factory()->create(['scope_level' => $level, 'scope_city_ids' => $cities]);
    $user->roles()->attach(Role::query()->where('code', $role)->value('id'));

    return $user;
}

function i3Api(StaffUser $user): TestCase
{
    $token = test()->postJson('/admin/v1/auth/login', ['identifier' => $user->email, 'password' => StaffUserFactory::PASSWORD])
        ->assertOk()->json('data.access_token');
    app('auth')->forgetGuards();

    return test()->withToken($token);
}

// ---- Permission seed = contract (IAM-I3.1) ---------------------------------------------------

it('seeds exactly the catalog codes and publishes them as PermissionCode in the admin OpenAPI', function (): void {
    $catalog = PermissionCatalog::codes();
    $seeded = DB::table('identity.permissions')->orderBy('sort')->pluck('code')->all();
    $spec = json_decode((string) file_get_contents(base_path('openapi/admin-v1.json')), true);

    expect($seeded)->toBe($catalog)
        ->and($spec['components']['schemas']['PermissionCode']['enum'])->toBe($catalog)
        ->and($catalog)->toContain('access.roles.view', 'orders.cancel.edit', 'settings.flags.edit');

    foreach (['customer-v1', 'vendor-v1'] as $other) {
        $otherSpec = json_decode((string) file_get_contents(base_path("openapi/{$other}.json")), true);
        expect($otherSpec['components']['schemas'] ?? [])->not->toHaveKey('PermissionCode');
    }
});

// ---- identity:create-staff scope (dev e2e accounts) ------------------------------------------

it('creates a city head with a city scope from --city', function (): void {
    $this->artisan('identity:create-staff', ['email' => 'Head@KiranaMart.test', 'name' => 'City Head', '--role' => 'city_head', '--city' => I3_CITY_B.', '.I3_CITY_A])
        ->expectsQuestion('Password (min 10, upper + lower case + number)', 'City-Head-2026')
        ->expectsOutputToContain('with role city_head, scope city e2e-city-a,e2e-city-b.')
        ->assertSuccessful();

    $user = StaffUser::query()->where('email', 'head@kiranamart.test')->firstOrFail();
    expect($user->accessScope()->toArray())->toBe(['level' => 'city', 'city_ids' => [I3_CITY_A, I3_CITY_B], 'store_ids' => []]);
});

it('creates a stores scope and keeps platform as the default', function (): void {
    $this->artisan('identity:create-staff', ['email' => 'store@kiranamart.test', 'name' => 'Store Lead', '--role' => 'store_manager', '--city' => I3_CITY_A, '--store' => 's1,s2'])
        ->expectsQuestion('Password (min 10, upper + lower case + number)', 'Store-Lead-2026')
        ->assertSuccessful();
    $this->artisan('identity:create-staff', ['email' => 'support@kiranamart.test', 'name' => 'Support Agent', '--role' => 'support'])
        ->expectsQuestion('Password (min 10, upper + lower case + number)', 'Support-Agent-2026')
        ->assertSuccessful();

    expect(StaffUser::query()->where('email', 'store@kiranamart.test')->firstOrFail()->accessScope()->toArray())
        ->toBe(['level' => 'stores', 'city_ids' => [I3_CITY_A], 'store_ids' => ['s1', 's2']])
        ->and(StaffUser::query()->where('email', 'support@kiranamart.test')->firstOrFail()->accessScope()->toArray())
        ->toBe(['level' => 'platform', 'city_ids' => [], 'store_ids' => []]);
});

it('refuses a scope wider than the role or stores without one city', function (): void {
    $this->artisan('identity:create-staff', ['email' => 'head@kiranamart.test', 'name' => 'City Head', '--role' => 'city_head'])
        ->expectsOutputToContain('Role city_head allows at most city scope')
        ->assertFailed();
    $this->artisan('identity:create-staff', ['email' => 'store@kiranamart.test', 'name' => 'Store Lead', '--store' => 's1'])
        ->expectsOutputToContain('--store needs exactly one --city')
        ->assertFailed();

    expect(StaffUser::query()->count())->toBe(0);
});

// ---- Three roles at API level (what the dev e2e checks in the browser) -----------------------

it('gives super admin, city head and support only their menus, 403 elsewhere and city-scoped data', function (): void {
    $superAdmin = i3Staff('super_admin');
    $cityHead = i3Staff('city_head', 'city', [I3_CITY_A]);
    $support = i3Staff('support');
    $inCityA = StaffUser::factory()->create(['scope_level' => 'city', 'scope_city_ids' => [I3_CITY_A]]);
    $inCityB = StaffUser::factory()->create(['scope_level' => 'city', 'scope_city_ids' => [I3_CITY_B]]);

    // Menus = page codes in /auth/me (the admin web builds the sidebar from them).
    $pages = fn (StaffUser $user): array => i3Api($user)->getJson('/admin/v1/auth/me')->assertOk()->json('data.permissions');
    expect($pages($superAdmin))->toContain('finance.transactions', 'access.roles', 'settings.flags')
        ->and($pages($cityHead))->toContain('orders.list', 'access.users', 'access.roles')
        ->not->toContain('finance.transactions', 'settings.flags', 'access.roles.create')
        ->and($pages($support))->toContain('support.tickets', 'orders.list')
        ->not->toContain('access.users', 'finance.transactions', 'orders.cancel');

    // 403 outside the role.
    i3Api($support)->getJson('/admin/v1/access/users')->assertForbidden();
    i3Api($support)->getJson('/admin/v1/access/roles')->assertForbidden();
    i3Api($cityHead)->postJson('/admin/v1/access/roles', ['name' => 'Nope', 'scope_level' => 'city', 'permissions' => []])
        ->assertForbidden();

    // Scoped list: the city head sees its city only; another city's record is "not found".
    $listed = fn (StaffUser $user): array => i3Api($user)->getJson('/admin/v1/access/users?per_page=100')->assertOk()->json('data.*.id');
    expect($listed($cityHead))->toContain($inCityA->id, $cityHead->id)
        ->not->toContain($inCityB->id, $superAdmin->id, $support->id)
        ->and($listed($superAdmin))->toContain($inCityA->id, $inCityB->id, $cityHead->id, $support->id);
    i3Api($cityHead)->getJson("/admin/v1/access/users/{$inCityB->id}")->assertNotFound();
    i3Api($cityHead)->getJson("/admin/v1/access/users/{$inCityA->id}")->assertOk();
});

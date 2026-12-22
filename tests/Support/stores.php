<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;
use Database\Factories\StaffUserFactory;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/*
 * Helpers of the Stores feature tests. Each test file loads them itself, so it also runs alone.
 */

/** Signs in a new staff user with this system role (or a new role with these permissions) and scope. */
function storeStaff(string|array $role, string $level = 'platform', array $cities = [], array $stores = [], string $name = 'Ravi Kumar'): TestCase
{
    $user = StaffUser::factory()->create([
        'name' => $name, 'scope_level' => $level, 'scope_city_ids' => $cities, 'scope_store_ids' => $stores,
    ]);

    if (is_array($role)) {
        $custom = new Role;
        $custom->forceFill(['name' => 'Role '.uniqid(), 'code' => uniqid('r'), 'is_system' => false, 'scope_level' => $level])->save();
        $custom->syncPermissions($role);
        $user->roles()->attach($custom->id);
    } else {
        $user->roles()->attach(Role::query()->where('code', $role)->firstOrFail()->id);
    }

    $token = test()->postJson('/admin/v1/auth/login', ['identifier' => $user->email, 'password' => StaffUserFactory::PASSWORD])
        ->assertOk()->json('data.access_token');
    app('auth')->forgetGuards();

    return test()->withToken($token);
}

/** @return array<string, string> field => first message */
function storeErrors(TestResponse $response): array
{
    $response->assertStatus(400)->assertJsonPath('code', 'VALIDATION_FAILED');

    return array_column(array_reverse($response->json('errors')), 'message', 'field');
}

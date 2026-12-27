<?php

declare(strict_types=1);

use App\Modules\Catalog\Application\Products\CountsProducts;
use App\Modules\Identity\Application\Access\PermissionCatalog;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;
use Database\Factories\StaffUserFactory;
use Illuminate\Testing\TestResponse;
use Tests\Fakes\FakeProductCounts;
use Tests\TestCase;

/** Signs in a new staff user with this system role. */
function catalogStaff(string $role = 'admin', array $attributes = []): TestCase
{
    $user = StaffUser::factory()->create(['scope_level' => 'platform', ...$attributes]);
    $user->roles()->attach(Role::query()->where('code', $role)->firstOrFail()->id);

    return catalogSignIn($user);
}

/** A city role made by staff that holds every catalog permission. */
function catalogCityStaff(): TestCase
{
    $role = Role::query()->create(['code' => 'city_catalog', 'name' => 'City catalog', 'scope_level' => 'city', 'is_system' => false]);
    $role->syncPermissions(array_values(array_filter(PermissionCatalog::codes(), fn (string $code): bool => str_starts_with($code, 'catalog.'))));
    $user = StaffUser::factory()->create(['scope_level' => 'city', 'scope_city_ids' => ['01KCXNKN0WN000000000000000']]);
    $user->roles()->attach($role->id);

    return catalogSignIn($user);
}

function catalogSignIn(StaffUser $user): TestCase
{
    $token = test()->postJson('/admin/v1/auth/login', ['identifier' => $user->email, 'password' => StaffUserFactory::PASSWORD])
        ->assertOk()->json('data.access_token');
    app('auth')->forgetGuards();

    return test()->withToken($token);
}

/** @param  array<string, int>  $counts  id of a category, brand, attribute, value or tax class => products */
function catalogProducts(array $counts): void
{
    app()->instance(CountsProducts::class, new FakeProductCounts($counts));
}

/** @return array<string, string> field => first message */
function catalogErrors(TestResponse $response): array
{
    $response->assertStatus(400)->assertJsonPath('code', 'VALIDATION_FAILED');

    return array_column(array_reverse($response->json('errors')), 'message', 'field');
}

<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\StaffUser;
use Database\Factories\StaffUserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

/*
 * KAN-158 (IAM-B1.1, B1.4): staff login, lockout after 5 wrong passwords, login rate limit.
 */

uses(RefreshDatabase::class);

beforeEach(function (): void {
    // The per-identifier login limit (5/min) is tested on its own; keep it out of the lockout tests.
    config(['api.rate_limits.login_per_identifier_per_minute' => 100]);
});

it('logs in with email and returns an access and a refresh token', function (): void {
    $user = StaffUser::factory()->create(['email' => 'ops@kiranamart.test']);

    $response = $this->postJson('/admin/v1/auth/login', [
        'identifier' => 'OPS@kiranamart.test',
        'password' => StaffUserFactory::PASSWORD,
    ]);

    $response->assertOk()
        ->assertJsonPath('data.token_type', 'Bearer')
        ->assertJsonPath('data.user.id', $user->id)
        ->assertJsonPath('data.user.email', 'ops@kiranamart.test')
        ->assertJsonStructure(['data' => [
            'access_token', 'access_token_expires_at', 'refresh_token', 'refresh_token_expires_at',
            'user' => ['roles', 'permissions', 'scope' => ['level', 'city_ids', 'store_ids']],
        ]]);

    expect($response->json('data.access_token'))->toStartWith('qcsa_')
        ->and($response->json('data.refresh_token'))->toStartWith('qcsr_')
        ->and(now()->diffInMinutes($response->json('data.access_token_expires_at')))->toEqualWithDelta(15, 0.1)
        ->and(now()->diffInDays($response->json('data.refresh_token_expires_at')))->toEqualWithDelta(7, 0.01)
        ->and($user->fresh()?->last_login_at)->not->toBeNull();
});

it('logs in with a mobile number', function (string $typed): void {
    StaffUser::factory()->create(['phone' => '+919876543210']);

    $this->postJson('/admin/v1/auth/login', ['identifier' => $typed, 'password' => StaffUserFactory::PASSWORD])
        ->assertOk();
})->with(['9876543210', '+91 98765 43210']);

it('rejects a wrong password or an unknown account with the same error', function (): void {
    StaffUser::factory()->create(['email' => 'ops@kiranamart.test']);

    $this->postJson('/admin/v1/auth/login', ['identifier' => 'ops@kiranamart.test', 'password' => 'wrong-password'])
        ->assertStatus(401)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('code', 'INVALID_CREDENTIALS');

    $this->postJson('/admin/v1/auth/login', ['identifier' => 'nobody@kiranamart.test', 'password' => 'wrong-password'])
        ->assertStatus(401)
        ->assertJsonPath('code', 'INVALID_CREDENTIALS');
});

it('validates the request', function (): void {
    $this->postJson('/admin/v1/auth/login', [])
        ->assertStatus(400)
        ->assertJsonPath('code', 'VALIDATION_FAILED')
        ->assertJsonPath('errors.0.field', 'identifier');
});

it('locks the account for 15 minutes after 5 wrong passwords', function (): void {
    $user = StaffUser::factory()->create(['email' => 'ops@kiranamart.test']);
    $wrong = ['identifier' => 'ops@kiranamart.test', 'password' => 'wrong-password'];

    foreach (range(1, 4) as $try) {
        $this->postJson('/admin/v1/auth/login', $wrong)->assertStatus(401);
    }

    $this->postJson('/admin/v1/auth/login', $wrong)
        ->assertStatus(423)
        ->assertJsonPath('code', 'ACCOUNT_LOCKED')
        ->assertHeader('Retry-After', '900');

    // Even the right password is refused while locked.
    $right = ['identifier' => 'ops@kiranamart.test', 'password' => StaffUserFactory::PASSWORD];
    $this->postJson('/admin/v1/auth/login', $right)->assertStatus(423);

    $this->travel(14)->minutes();
    $this->postJson('/admin/v1/auth/login', $right)->assertStatus(423);

    $this->travel(2)->minutes();
    $this->postJson('/admin/v1/auth/login', $right)->assertOk();

    expect($user->fresh()?->failed_login_attempts)->toBe(0)
        ->and($user->fresh()?->locked_until)->toBeNull();
});

it('resets the failure count after a successful login', function (): void {
    StaffUser::factory()->create(['email' => 'ops@kiranamart.test']);
    $wrong = ['identifier' => 'ops@kiranamart.test', 'password' => 'wrong-password'];
    $right = ['identifier' => 'ops@kiranamart.test', 'password' => StaffUserFactory::PASSWORD];

    foreach (range(1, 4) as $try) {
        $this->postJson('/admin/v1/auth/login', $wrong)->assertStatus(401);
    }

    $this->postJson('/admin/v1/auth/login', $right)->assertOk();
    $this->postJson('/admin/v1/auth/login', $wrong)->assertStatus(401);
});

it('refuses a deactivated account after the password check', function (): void {
    StaffUser::factory()->inactive()->create(['email' => 'old@kiranamart.test']);

    $this->postJson('/admin/v1/auth/login', ['identifier' => 'old@kiranamart.test', 'password' => StaffUserFactory::PASSWORD])
        ->assertStatus(403)
        ->assertJsonPath('code', 'ACCOUNT_DISABLED');
});

it('returns 429 when the login rate limit is exceeded', function (): void {
    config(['api.rate_limits.login_per_identifier_per_minute' => 5]);
    $body = ['identifier' => 'nobody@kiranamart.test', 'password' => 'wrong-password'];

    foreach (range(1, 5) as $try) {
        $this->postJson('/admin/v1/auth/login', $body)->assertStatus(401);
    }

    $this->postJson('/admin/v1/auth/login', $body)
        ->assertStatus(429)
        ->assertJsonPath('code', 'RATE_LIMITED')
        ->assertHeader('Retry-After');
});

it('stores passwords as bcrypt/argon2id hashes and never returns them', function (): void {
    $user = StaffUser::factory()->create();

    expect(Hash::info($user->password)['algoName'])->toBeIn(['bcrypt', 'argon2id'])
        ->and($user->password)->not->toBe(StaffUserFactory::PASSWORD)
        ->and($user->toArray())->not->toHaveKeys(['password', 'password_history']);
});

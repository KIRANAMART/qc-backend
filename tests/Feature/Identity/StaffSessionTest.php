<?php

declare(strict_types=1);

use App\Modules\Identity\Domain\Models\StaffSession;
use App\Modules\Identity\Domain\Models\StaffUser;
use Database\Factories\StaffUserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

/*
 * KAN-158 (IAM-B1.2): refresh token rotation and reuse detection, logout, me.
 */

uses(RefreshDatabase::class);

function staffLogin(object $test, StaffUser $user, bool $remember = false): TestResponse
{
    return $test->postJson('/admin/v1/auth/login', [
        'identifier' => $user->email,
        'password' => StaffUserFactory::PASSWORD,
        'remember' => $remember,
    ])->assertOk();
}

it('returns the signed-in staff member on me', function (): void {
    $user = StaffUser::factory()->create(['name' => 'Asha Ops']);
    $access = staffLogin($this, $user)->json('data.access_token');

    $this->withToken($access)->getJson('/admin/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.name', 'Asha Ops')
        ->assertJsonPath('data.roles', [])
        ->assertJsonPath('data.permissions', [])
        ->assertJsonMissingPath('data.password');
});

it('answers 401 on me without a valid token', function (?string $token): void {
    $request = $token === null ? $this : $this->withToken($token);

    $request->getJson('/admin/v1/auth/me')
        ->assertStatus(401)
        ->assertJsonPath('code', 'UNAUTHENTICATED');
})->with([null, 'qcsa_not-a-real-token', 'qcsr_refresh-is-not-access']);

it('expires the access token after 15 minutes', function (): void {
    $access = staffLogin($this, StaffUser::factory()->create())->json('data.access_token');

    $this->travel(16)->minutes();

    $this->withToken($access)->getJson('/admin/v1/auth/me')->assertStatus(401);
});

it('rotates the refresh token', function (): void {
    $login = staffLogin($this, StaffUser::factory()->create());

    $refreshed = $this->postJson('/admin/v1/auth/refresh', ['refresh_token' => $login->json('data.refresh_token')])
        ->assertOk();

    expect($refreshed->json('data.refresh_token'))->not->toBe($login->json('data.refresh_token'))
        ->and($refreshed->json('data.access_token'))->not->toBe($login->json('data.access_token'));

    $this->withToken($refreshed->json('data.access_token'))->getJson('/admin/v1/auth/me')->assertOk();
    $this->postJson('/admin/v1/auth/refresh', ['refresh_token' => $refreshed->json('data.refresh_token')])->assertOk();
});

it('revokes the whole session when a used refresh token is presented again', function (): void {
    $login = staffLogin($this, StaffUser::factory()->create());
    $first = $login->json('data.refresh_token');

    $second = $this->postJson('/admin/v1/auth/refresh', ['refresh_token' => $first])->assertOk();

    // An attacker (or a stale tab) replays the old token.
    $this->postJson('/admin/v1/auth/refresh', ['refresh_token' => $first])
        ->assertStatus(401)
        ->assertJsonPath('code', 'REFRESH_TOKEN_REUSED');

    // The legitimate new tokens are dead too.
    $this->postJson('/admin/v1/auth/refresh', ['refresh_token' => $second->json('data.refresh_token')])
        ->assertStatus(401)
        ->assertJsonPath('code', 'INVALID_REFRESH_TOKEN');
    $this->withToken($second->json('data.access_token'))->getJson('/admin/v1/auth/me')->assertStatus(401);

    expect(StaffSession::query()->sole()->revoke_reason)->toBe(StaffSession::REVOKED_REFRESH_REUSE);
});

it('rejects an unknown or expired refresh token', function (): void {
    $this->postJson('/admin/v1/auth/refresh', ['refresh_token' => 'qcsr_unknown'])
        ->assertStatus(401)
        ->assertJsonPath('code', 'INVALID_REFRESH_TOKEN');

    $refresh = staffLogin($this, StaffUser::factory()->create(), remember: true)->json('data.refresh_token');
    $this->travel(8)->days();

    $this->postJson('/admin/v1/auth/refresh', ['refresh_token' => $refresh])->assertStatus(401);
});

it('ends a session without remember me after 8 hours idle', function (): void {
    $user = StaffUser::factory()->create();
    $refresh = staffLogin($this, $user)->json('data.refresh_token');
    $this->travel(8)->hours();
    $this->travel(1)->minutes();

    $this->postJson('/admin/v1/auth/refresh', ['refresh_token' => $refresh])->assertStatus(401);

    $remembered = staffLogin($this, $user, remember: true)->json('data.refresh_token');
    $this->travel(9)->hours();

    $this->postJson('/admin/v1/auth/refresh', ['refresh_token' => $remembered])->assertOk();
});

it('logs out: access and refresh token stop working', function (): void {
    $login = staffLogin($this, StaffUser::factory()->create());
    $access = $login->json('data.access_token');

    $this->withToken($access)->postJson('/admin/v1/auth/logout')->assertNoContent();
    app('auth')->forgetGuards(); // a real next request starts with a fresh guard

    $this->withToken($access)->getJson('/admin/v1/auth/me')->assertStatus(401);
    $this->postJson('/admin/v1/auth/refresh', ['refresh_token' => $login->json('data.refresh_token')])
        ->assertStatus(401);
});

it('keeps other devices signed in on logout', function (): void {
    $user = StaffUser::factory()->create();
    $laptop = staffLogin($this, $user)->json('data.access_token');
    $phone = staffLogin($this, $user)->json('data.access_token');

    $this->withToken($laptop)->postJson('/admin/v1/auth/logout')->assertNoContent();
    app('auth')->forgetGuards();

    $this->withToken($phone)->getJson('/admin/v1/auth/me')->assertOk();
});

it('stops a deactivated account at once', function (): void {
    $user = StaffUser::factory()->create();
    $access = staffLogin($this, $user)->json('data.access_token');

    $user->forceFill(['status' => 'inactive'])->save();

    $this->withToken($access)->getJson('/admin/v1/auth/me')->assertStatus(401);
});

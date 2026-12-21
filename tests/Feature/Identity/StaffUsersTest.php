<?php

declare(strict_types=1);

use App\Modules\Identity\Application\Access\ResolvesStaffAccess;
use App\Modules\Identity\Application\Access\StaffAccess;
use App\Modules\Identity\Domain\Enums\StaffStatus;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Identity\Domain\Models\StaffSession;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Infrastructure\Notifications\StaffInviteNotification;
use Database\Factories\StaffUserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

/*
 * KAN-159 (IAM-B2): staff users API under /admin/v1/access/users.
 * These tests give permissions through a fake ResolvesStaffAccess; real roles and scope are tested in
 * RolesAndScopeTest (KAN-160).
 */

uses(RefreshDatabase::class);

const ALL_USER_PERMISSIONS = ['access.users.view', 'access.users.create', 'access.users.edit', 'access.users.delete'];

/** Signs in a staff user who has these permissions and returns their bearer token. */
function adminToken(object $test, array $permissions = ALL_USER_PERMISSIONS, ?StaffUser $user = null): string
{
    $user ??= StaffUser::factory()->create(['email' => 'admin@kiranamart.test']);

    app()->instance(ResolvesStaffAccess::class, new class($user->id, $permissions) implements ResolvesStaffAccess
    {
        /** @param list<string> $permissions */
        public function __construct(private string $userId, private array $permissions) {}

        public function for(StaffUser $user): StaffAccess
        {
            return new StaffAccess(permissions: $user->id === $this->userId ? $this->permissions : []);
        }
    });

    return test()->postJson('/admin/v1/auth/login', [
        'identifier' => $user->email,
        'password' => StaffUserFactory::PASSWORD,
    ])->assertOk()->json('data.access_token');
}

/** @return list<string> */
function errorFields(TestResponse $response): array
{
    return array_values(array_unique(array_column($response->json('errors') ?? [], 'field')));
}

// ---- List and show (IAM-B2.1) --------------------------------------------------------------

it('lists staff users newest first with pagination', function (): void {
    $token = adminToken($this);
    StaffUser::factory()->count(3)->sequence(
        ['created_at' => now()->subDays(3)],
        ['created_at' => now()->subDays(2)],
        ['created_at' => now()->subDay(), 'name' => 'Newest Person'],
    )->create();

    $this->withToken($token)->getJson('/admin/v1/access/users?per_page=2')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 4)
        ->assertJsonPath('meta.per_page', 2)
        ->assertJsonMissingPath('data.0.password');
});

it('searches by name, email or mobile and filters by status', function (): void {
    $token = adminToken($this);
    StaffUser::factory()->create(['name' => 'Ravi Kumar', 'email' => 'ravi@kiranamart.test', 'phone' => '+919812345678']);
    StaffUser::factory()->inactive()->create(['name' => 'Meena Shah', 'email' => 'meena@kiranamart.test']);

    $this->withToken($token)->getJson('/admin/v1/access/users?search=ravi')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Ravi Kumar');
    $this->withToken($token)->getJson('/admin/v1/access/users?search=98123')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.email', 'ravi@kiranamart.test');
    $this->withToken($token)->getJson('/admin/v1/access/users?status=inactive')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Meena Shah');
    $this->withToken($token)->getJson('/admin/v1/access/users?status=deleted')
        ->assertStatus(400)->assertJsonPath('code', 'VALIDATION_FAILED');
});

it('shows one staff user and answers 404 for an unknown id', function (): void {
    $token = adminToken($this);
    $user = StaffUser::factory()->create(['name' => 'Asha Ops']);

    $this->withToken($token)->getJson("/admin/v1/access/users/{$user->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.name', 'Asha Ops')
        ->assertJsonPath('data.status', 'active');

    $this->withToken($token)->getJson('/admin/v1/access/users/01JZZZZZZZZZZZZZZZZZZZZZZZ')
        ->assertNotFound()->assertJsonPath('code', 'NOT_FOUND');
});

// ---- Create and invite (IAM-B2.2) ----------------------------------------------------------

it('creates an invited user, emails a set-password link and audits it', function (): void {
    Notification::fake();
    $token = adminToken($this);

    $id = $this->withToken($token)->postJson('/admin/v1/access/users', [
        'name' => 'Kiran Patel',
        'email' => 'Kiran@KiranaMart.test',
        'phone' => '98765 43210',
    ])->assertCreated()
        ->assertJsonPath('data.status', 'invited')
        ->assertJsonPath('data.email', 'kiran@kiranamart.test')
        ->assertJsonPath('data.phone', '+919876543210')
        ->json('data.id');

    $user = StaffUser::query()->findOrFail($id);
    $sentToken = null;
    Notification::assertSentTo($user, StaffInviteNotification::class, function (StaffInviteNotification $n) use (&$sentToken): bool {
        $sentToken = $n->token;

        return str_contains($n->inviteUrl(), 'token=');
    });

    expect(AuditEntry::query()->where('action', 'staff_user.created')->where('subject_id', $id)->exists())->toBeTrue();

    // Invited users can't sign in until they set a password with the link...
    $this->postJson('/admin/v1/auth/login', ['identifier' => 'kiran@kiranamart.test', 'password' => 'anything'])
        ->assertStatus(401);

    // ...which makes them active.
    $this->postJson('/admin/v1/auth/password/reset', ['token' => $sentToken, 'password' => 'Fresh-Start-99', 'password_confirmation' => 'Fresh-Start-99'])
        ->assertNoContent();
    expect($user->fresh()->status)->toBe(StaffStatus::Active);
    $this->postJson('/admin/v1/auth/login', ['identifier' => 'kiran@kiranamart.test', 'password' => 'Fresh-Start-99'])->assertOk();
});

it('expires the invite link after 48 hours', function (): void {
    Notification::fake();
    $token = adminToken($this);
    $id = $this->withToken($token)->postJson('/admin/v1/access/users', ['name' => 'Late Larry', 'email' => 'larry@kiranamart.test'])
        ->assertCreated()->json('data.id');

    $sent = Notification::sent(StaffUser::query()->findOrFail($id), StaffInviteNotification::class)->first();
    $this->travel(49)->hours();

    $this->postJson('/admin/v1/auth/password/reset', ['token' => $sent->token, 'password' => 'Fresh-Start-99', 'password_confirmation' => 'Fresh-Start-99'])
        ->assertStatus(400)->assertJsonPath('code', 'RESET_TOKEN_INVALID');
});

it('rejects duplicate email or mobile and invalid input', function (): void {
    Notification::fake();
    $token = adminToken($this);
    StaffUser::factory()->create(['email' => 'taken@kiranamart.test', 'phone' => '+919000000001']);

    $r = $this->withToken($token)->postJson('/admin/v1/access/users', ['name' => 'Dup', 'email' => 'TAKEN@kiranamart.test'])
        ->assertStatus(400)->assertJsonPath('code', 'VALIDATION_FAILED');
    expect(errorFields($r))->toEqualCanonicalizing(['email']);
    $r = $this->withToken($token)->postJson('/admin/v1/access/users', ['name' => 'Dup', 'email' => 'new@kiranamart.test', 'phone' => '9000000001'])
        ->assertStatus(400);
    expect(errorFields($r))->toEqualCanonicalizing(['phone']);
    $r = $this->withToken($token)->postJson('/admin/v1/access/users', ['name' => '', 'email' => 'not-an-email', 'phone' => '12345'])
        ->assertStatus(400);
    expect(errorFields($r))->toEqualCanonicalizing(['name', 'email', 'phone']);

    Notification::assertNothingSent();
});

// ---- Update (IAM-B2.3) ---------------------------------------------------------------------

it('updates a staff user and audits only the changed fields', function (): void {
    $token = adminToken($this);
    $user = StaffUser::factory()->create(['name' => 'Old Name', 'email' => 'same@kiranamart.test', 'phone' => null]);

    $this->withToken($token)->patchJson("/admin/v1/access/users/{$user->id}", [
        'name' => 'New Name', 'email' => 'same@kiranamart.test', 'phone' => '9123456780',
    ])->assertOk()
        ->assertJsonPath('data.name', 'New Name')
        ->assertJsonPath('data.phone', '+919123456780');

    $entry = AuditEntry::query()->where('action', 'staff_user.updated')->where('subject_id', $user->id)->sole();
    expect($entry->changes)->toEqualCanonicalizing([
        'name' => ['from' => 'Old Name', 'to' => 'New Name'],
        'phone' => ['from' => null, 'to' => '+919123456780'],
    ])->and($entry->actor_id)->not->toBeNull();
});

it('keeps its own email when updating but rejects another user\'s', function (): void {
    $token = adminToken($this);
    $user = StaffUser::factory()->create(['email' => 'mine@kiranamart.test']);
    StaffUser::factory()->create(['email' => 'theirs@kiranamart.test']);

    $this->withToken($token)->patchJson("/admin/v1/access/users/{$user->id}", ['name' => 'Same', 'email' => 'mine@kiranamart.test'])
        ->assertOk();
    $r = $this->withToken($token)->patchJson("/admin/v1/access/users/{$user->id}", ['name' => 'Same', 'email' => 'theirs@kiranamart.test'])
        ->assertStatus(400);
    expect(errorFields($r))->toEqualCanonicalizing(['email']);
});

// ---- Deactivate and reactivate (IAM-B2.4) --------------------------------------------------

it('deactivates a user: sessions revoked, login blocked, reason audited', function (): void {
    $token = adminToken($this);
    $user = StaffUser::factory()->create();
    $userAccess = $this->postJson('/admin/v1/auth/login', ['identifier' => $user->email, 'password' => StaffUserFactory::PASSWORD])
        ->assertOk()->json('data.access_token');
    app('auth')->forgetGuards();

    $this->withToken($token)->postJson("/admin/v1/access/users/{$user->id}/deactivate", ['reason' => 'Left the company'])
        ->assertOk()
        ->assertJsonPath('data.status', 'inactive')
        ->assertJsonPath('data.deactivation_reason', 'Left the company');
    app('auth')->forgetGuards();

    expect(StaffSession::query()->where('staff_user_id', $user->id)->whereNull('revoked_at')->count())->toBe(0);
    $this->withToken($userAccess)->getJson('/admin/v1/auth/me')->assertStatus(401);
    $this->postJson('/admin/v1/auth/login', ['identifier' => $user->email, 'password' => StaffUserFactory::PASSWORD])
        ->assertStatus(403)->assertJsonPath('code', 'ACCOUNT_DISABLED');

    $entry = AuditEntry::query()->where('action', 'staff_user.deactivated')->sole();
    expect($entry->reason)->toBe('Left the company');
});

it('requires a reason and refuses self-deactivation or deactivating twice', function (): void {
    $admin = StaffUser::factory()->create();
    $token = adminToken($this, user: $admin);
    $other = StaffUser::factory()->inactive()->create();

    $r = $this->withToken($token)->postJson("/admin/v1/access/users/{$admin->id}/deactivate", [])
        ->assertStatus(400);
    expect(errorFields($r))->toEqualCanonicalizing(['reason']);
    $this->withToken($token)->postJson("/admin/v1/access/users/{$admin->id}/deactivate", ['reason' => 'Testing'])
        ->assertStatus(409)->assertJsonPath('code', 'CANNOT_DEACTIVATE_SELF');
    $this->withToken($token)->postJson("/admin/v1/access/users/{$other->id}/deactivate", ['reason' => 'Again'])
        ->assertStatus(409)->assertJsonPath('code', 'STAFF_USER_ALREADY_INACTIVE');
});

it('reactivates a user who can then sign in again', function (): void {
    $token = adminToken($this);
    $user = StaffUser::factory()->create();
    $user->forceFill(['password_changed_at' => now()])->save();
    $this->withToken($token)->postJson("/admin/v1/access/users/{$user->id}/deactivate", ['reason' => 'On leave'])->assertOk();

    $this->withToken($token)->postJson("/admin/v1/access/users/{$user->id}/reactivate")
        ->assertOk()
        ->assertJsonPath('data.status', 'active')
        ->assertJsonPath('data.deactivation_reason', null);
    app('auth')->forgetGuards();

    $this->postJson('/admin/v1/auth/login', ['identifier' => $user->email, 'password' => StaffUserFactory::PASSWORD])->assertOk();
    expect(AuditEntry::query()->where('action', 'staff_user.reactivated')->count())->toBe(1);

    $this->withToken($token)->postJson("/admin/v1/access/users/{$user->id}/reactivate")
        ->assertStatus(409)->assertJsonPath('code', 'STAFF_USER_NOT_INACTIVE');
});

it('sends a new invite when reactivating a user who never set a password', function (): void {
    Notification::fake();
    $token = adminToken($this);
    $id = $this->withToken($token)->postJson('/admin/v1/access/users', ['name' => 'Never Set', 'email' => 'never@kiranamart.test'])
        ->assertCreated()->json('data.id');
    $this->withToken($token)->postJson("/admin/v1/access/users/{$id}/deactivate", ['reason' => 'Wrong person'])->assertOk();

    $this->withToken($token)->postJson("/admin/v1/access/users/{$id}/reactivate")
        ->assertOk()->assertJsonPath('data.status', 'invited');

    Notification::assertSentToTimes(StaffUser::query()->findOrFail($id), StaffInviteNotification::class, 2);
});

// ---- Resend invite (KAN-171) ---------------------------------------------------------------

it('resends the invite: new link works, the old one is dead, audited', function (): void {
    Notification::fake();
    $token = adminToken($this);
    $id = $this->withToken($token)->postJson('/admin/v1/access/users', ['name' => 'Late Joiner', 'email' => 'late@kiranamart.test'])
        ->assertCreated()->json('data.id');
    $user = StaffUser::query()->findOrFail($id);

    $this->withToken($token)->postJson("/admin/v1/access/users/{$id}/resend-invite")
        ->assertOk()->assertJsonPath('data.status', 'invited');

    $tokens = [];
    Notification::assertSentToTimes($user, StaffInviteNotification::class, 2);
    Notification::assertSentTo($user, StaffInviteNotification::class, function (StaffInviteNotification $n) use (&$tokens): bool {
        $tokens[] = $n->token;

        return true;
    });
    [$old, $new] = $tokens;

    $this->postJson('/admin/v1/auth/password/reset', ['token' => $old, 'password' => 'Second-Try-123', 'password_confirmation' => 'Second-Try-123'])
        ->assertStatus(400);
    $this->postJson('/admin/v1/auth/password/reset', ['token' => $new, 'password' => 'Second-Try-123', 'password_confirmation' => 'Second-Try-123'])
        ->assertNoContent();
    expect($user->fresh()->status)->toBe(StaffStatus::Active);
    expect(AuditEntry::query()->where('action', 'staff_user.invite_resent')->where('subject_id', $id)->count())->toBe(1);
});

it('refuses to resend an invite to an active or inactive user', function (): void {
    Notification::fake();
    $token = adminToken($this);
    $active = StaffUser::factory()->create();
    $inactive = StaffUser::factory()->inactive()->create();

    foreach ([$active, $inactive] as $user) {
        $this->withToken($token)->postJson("/admin/v1/access/users/{$user->id}/resend-invite")
            ->assertStatus(409)->assertJsonPath('code', 'STAFF_USER_NOT_INVITED');
    }
    Notification::assertNothingSent();
});

// ---- Whole flow through the real mailer (KAN-171) -----------------------------------------

it('invite email -> set password -> sign in -> deactivate signs out and blocks sign-in', function (): void {
    config(['identity.staff.invite_url' => 'https://admin.example.test/set-password']);
    $token = adminToken($this);

    $id = $this->withToken($token)->postJson('/admin/v1/access/users', ['name' => 'Flow Person', 'email' => 'flow@kiranamart.test'])
        ->assertCreated()->json('data.id');

    // The array mailer keeps what the configured mailer would send (Brevo on dev, KAN-170).
    $messages = app('mailer')->getSymfonyTransport()->messages();
    expect($messages)->toHaveCount(1);
    $email = $messages->first()->getOriginalMessage();
    expect($email->getTo()[0]->getAddress())->toBe('flow@kiranamart.test');
    expect($email->getSubject())->toBe('You are invited to the KiranaMart admin');
    preg_match('#https://admin\.example\.test/set-password\?token=([A-Za-z0-9]+)#', (string) $email->getHtmlBody(), $m);
    expect($m)->toHaveCount(2);

    $this->postJson('/admin/v1/auth/password/reset', ['token' => $m[1], 'password' => 'Flow-Person-42', 'password_confirmation' => 'Flow-Person-42'])
        ->assertNoContent();
    $session = $this->postJson('/admin/v1/auth/login', ['identifier' => 'flow@kiranamart.test', 'password' => 'Flow-Person-42'])
        ->assertOk()->json('data');
    app('auth')->forgetGuards();
    $this->withToken($session['access_token'])->getJson('/admin/v1/auth/me')->assertOk();
    app('auth')->forgetGuards();

    $this->withToken($token)->postJson("/admin/v1/access/users/{$id}/deactivate", ['reason' => 'Flow test done'])->assertOk();
    app('auth')->forgetGuards();

    $this->withToken($session['access_token'])->getJson('/admin/v1/auth/me')->assertStatus(401);
    $this->postJson('/admin/v1/auth/refresh', ['refresh_token' => $session['refresh_token']])->assertStatus(401);
    $this->postJson('/admin/v1/auth/login', ['identifier' => 'flow@kiranamart.test', 'password' => 'Flow-Person-42'])
        ->assertStatus(403)->assertJsonPath('code', 'ACCOUNT_DISABLED');
});

// ---- Access control ------------------------------------------------------------------------

it('answers 401 without a token', function (string $method, string $uri): void {
    $this->json($method, $uri)->assertStatus(401)->assertJsonPath('code', 'UNAUTHENTICATED');
})->with([
    ['GET', '/admin/v1/access/users'],
    ['POST', '/admin/v1/access/users'],
]);

it('answers 403 for each endpoint without its permission', function (string $method, string $path, array $granted): void {
    $target = StaffUser::factory()->create();
    $token = adminToken($this, $granted);

    $this->withToken($token)->json($method, '/admin/v1/access/users'.str_replace('{id}', $target->id, $path), [
        'name' => 'X Y', 'email' => 'x@kiranamart.test', 'reason' => 'Because',
    ])->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
})->with([
    'list' => ['GET', '', ['access.users.create']],
    'show' => ['GET', '/{id}', ['access.users.edit']],
    'create' => ['POST', '', ['access.users.view']],
    'update' => ['PATCH', '/{id}', ['access.users.view']],
    'deactivate' => ['POST', '/{id}/deactivate', ['access.users.view', 'access.users.edit']],
    'reactivate' => ['POST', '/{id}/reactivate', ['access.users.view', 'access.users.edit']],
    'resend invite' => ['POST', '/{id}/resend-invite', ['access.users.view', 'access.users.edit']],
]);

it('gives a staff user without roles no access', function (): void {
    $user = StaffUser::factory()->create();
    $token = $this->postJson('/admin/v1/auth/login', ['identifier' => $user->email, 'password' => StaffUserFactory::PASSWORD])
        ->json('data.access_token');

    $this->withToken($token)->getJson('/admin/v1/access/users')->assertForbidden();
});

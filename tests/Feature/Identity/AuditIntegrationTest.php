<?php

declare(strict_types=1);

use App\Modules\Identity\Application\Audit\ArchiveOldAuditEntries;
use App\Modules\Identity\Application\Audit\AuditRedactor;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Domain\Models\VendorUser;
use App\Modules\Notifications\Contracts\SmsSender;
use Database\Factories\StaffUserFactory;
use Database\Factories\VendorUserFactory;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Fakes\FakeSmsSender;
use Tests\TestCase;

/*
 * KAN-173 (IAM-I4): audit log end to end.
 *   AC1 login, user and role changes are in the list API at once (the admin web refreshes it every 30 s)
 *   AC2 no password, token or OTP in any entry, after every sign-in flow of staff, vendors and customers
 *   scope: retention (1 year online, then archive) and masking in the list as well as the drawer
 */

uses(RefreshDatabase::class);

function i4Staff(string $role, array $attributes = []): StaffUser
{
    $user = StaffUser::factory()->create($attributes);
    $user->roles()->attach(Role::query()->where('code', $role)->value('id'));

    return $user;
}

function i4Api(?string $token = null): TestCase
{
    app('auth')->forgetGuards();

    return $token === null ? test()->withoutToken() : test()->withToken($token);
}

/** Every stored value of every entry, as one string (timestamps included). */
function i4Dump(): string
{
    return AuditEntry::query()->get()->map(fn (AuditEntry $e): string => json_encode($e->getAttributes()) ?: '')->implode("\n");
}

/** Only what people or code wrote into entries (changes, reason, user agent): for short secrets like an OTP. */
function i4Written(): string
{
    return DB::table('identity.audit_entries')->get(['changes', 'reason', 'user_agent', 'subject_id'])
        ->map(fn (object $row): string => json_encode($row) ?: '')->implode("\n");
}

/** The plain token of the last link in the last mail sent. */
function i4MailToken(): string
{
    $html = (string) app('mailer')->getSymfonyTransport()->messages()->last()?->getOriginalMessage()->getHtmlBody();
    preg_match('#token=([A-Za-z0-9]+)#', $html, $m);
    expect($m)->toHaveCount(2);

    return $m[1];
}

// ---- AC1: IAM changes show up in the log ------------------------------------------------------

it('lists login, user and role changes in the audit log right after they happen', function (): void {
    $super = i4Staff('super_admin');
    $other = i4Staff('admin');

    i4Api()->postJson('/admin/v1/auth/login', ['identifier' => $other->email, 'password' => 'Wrong-Password-9'])->assertUnauthorized();
    $token = i4Api()->postJson('/admin/v1/auth/login', ['identifier' => $super->email, 'password' => StaffUserFactory::PASSWORD])
        ->assertOk()->json('data.access_token');

    $userId = i4Api($token)->postJson('/admin/v1/access/users', ['name' => 'Audit Person', 'email' => 'audit.person@kiranamart.test'])
        ->assertCreated()->json('data.id');
    i4Api($token)->patchJson("/admin/v1/access/users/{$userId}", ['name' => 'Audit Persona', 'email' => 'audit.person@kiranamart.test'])->assertOk();
    $roleId = i4Api($token)->postJson('/admin/v1/access/roles', ['name' => 'Audit readers', 'scope_level' => 'platform', 'permissions' => ['access.audit.view']])
        ->assertCreated()->json('data.id');
    i4Api($token)->patchJson("/admin/v1/access/roles/{$roleId}", ['name' => 'Audit readers', 'scope_level' => 'platform', 'permissions' => ['access.audit.view', 'access.users.view']])
        ->assertOk();
    i4Api($token)->putJson("/admin/v1/access/users/{$userId}/access", ['role_ids' => [$roleId], 'scope' => ['level' => 'platform']])->assertOk();
    i4Api($token)->postJson("/admin/v1/access/users/{$userId}/deactivate", ['reason' => 'Audit test finished'])->assertOk();

    $list = i4Api($token)->getJson('/admin/v1/access/audit-log')->assertOk()->json('data');
    $actions = array_column($list, 'action');

    expect($actions)->toContain('auth.login_failed', 'auth.login', 'staff_user.created', 'staff_user.updated',
        'role.created', 'role.updated', 'staff_user.access_changed', 'staff_user.deactivated')
        ->and($actions[0])->toBe('staff_user.deactivated');

    $roleUpdate = collect($list)->firstWhere('action', 'role.updated');
    expect($roleUpdate['actor']['id'])->toBe($super->id)
        ->and($roleUpdate['subject_id'])->toBe($roleId)
        ->and($roleUpdate['changes'])->toHaveKey('permissions');

    // Filters the admin web uses: actor, module, action prefix.
    $mine = i4Api($token)->getJson("/admin/v1/access/audit-log?actor_id={$super->id}&module=identity&action=role.*")->assertOk()->json('data');
    expect(array_column($mine, 'action'))->toEqualCanonicalizing(['role.created', 'role.updated']);
});

// ---- AC2: no password, token or OTP anywhere ------------------------------------------------

it('keeps every password, token, link and OTP of all IAM flows out of the audit log', function (): void {
    $sms = new FakeSmsSender;
    $this->app->instance(SmsSender::class, $sms);
    $secrets = [StaffUserFactory::PASSWORD, VendorUserFactory::PASSWORD];

    // Staff: wrong password, login, refresh, invite -> set password, forgot -> reset, logout.
    $super = i4Staff('super_admin');
    i4Api()->postJson('/admin/v1/auth/login', ['identifier' => $super->email, 'password' => $secrets[] = 'Typo-Password-77'])->assertUnauthorized();
    $session = i4Api()->postJson('/admin/v1/auth/login', ['identifier' => $super->email, 'password' => StaffUserFactory::PASSWORD])->assertOk()->json('data');
    $refreshed = i4Api()->postJson('/admin/v1/auth/refresh', ['refresh_token' => $session['refresh_token']])->assertOk()->json('data');
    array_push($secrets, $session['access_token'], $session['refresh_token'], $refreshed['access_token'], $refreshed['refresh_token']);
    $token = $refreshed['access_token'];

    $invitedId = i4Api($token)->postJson('/admin/v1/access/users', ['name' => 'Invited Person', 'email' => 'invited@kiranamart.test'])
        ->assertCreated()->json('data.id');
    $secrets[] = $invite = i4MailToken();
    i4Api()->postJson('/admin/v1/auth/password/reset', ['token' => $invite, 'password' => $secrets[] = 'Invited-Pass-2026', 'password_confirmation' => 'Invited-Pass-2026'])
        ->assertNoContent();

    i4Api()->postJson('/admin/v1/auth/password/forgot', ['identifier' => 'invited@kiranamart.test'])->assertStatus(202);
    $secrets[] = $reset = i4MailToken();
    i4Api()->postJson('/admin/v1/auth/password/reset', ['token' => $reset, 'password' => $secrets[] = 'Changed-Pass-2027', 'password_confirmation' => 'Changed-Pass-2027'])
        ->assertNoContent();

    // A token pasted into a free-text reason is cut out too.
    i4Api($token)->postJson("/admin/v1/access/users/{$invitedId}/deactivate", ['reason' => "Leaked Bearer {$token} in chat"])->assertOk();
    i4Api($token)->postJson('/admin/v1/auth/logout')->assertNoContent();

    // Vendor: wrong password, login, forgot -> reset (link by SMS).
    VendorUser::factory()->owner()->create(['phone' => '+918765432109']);
    i4Api()->postJson('/vendor/v1/auth/login', ['identifier' => '8765432109', 'password' => $secrets[] = 'Vendor-Typo-55'])->assertUnauthorized();
    $vendor = i4Api()->postJson('/vendor/v1/auth/login', ['identifier' => '8765432109', 'password' => VendorUserFactory::PASSWORD])->assertOk()->json('data');
    array_push($secrets, $vendor['access_token'], $vendor['refresh_token']);
    i4Api()->postJson('/vendor/v1/auth/password/forgot', ['identifier' => '8765432109'])->assertStatus(202);
    preg_match('/token=([A-Za-z0-9]+)/', (string) end($sms->sent)['message'], $m);
    $secrets[] = $m[1];
    i4Api()->postJson('/vendor/v1/auth/password/reset', ['token' => $m[1], 'password' => $secrets[] = 'Vendor-New-Pass-8', 'password_confirmation' => 'Vendor-New-Pass-8'])
        ->assertNoContent();

    // Customer: OTP request + verify.
    i4Api()->postJson('/customer/v1/auth/otp/request', ['phone' => '9876543210'])->assertStatus(202);
    $otp = $sms->lastCode('+919876543210');
    $customer = i4Api()->postJson('/customer/v1/auth/otp/verify', ['phone' => '+919876543210', 'code' => $otp])->assertOk()->json('data');
    array_push($secrets, $customer['access_token'], $customer['refresh_token']);

    // Another module recording a change with secrets under a harmless name.
    app(RecordAudit::class)->record('settings', 'integration.updated', 'integration', 'google', after: [
        'note' => 'id token eyJhbGciOiJSUzI1NiJ9.eyJzdWIiOiIxMjM0NTY3ODkwIn0.c2lnbmF0dXJlLXBhcnQ',
        'hash' => '$2y$12$abcdefghijklmnopqrstuuWmZ3l5dN5p8b0Q8kq8XwM2c7zv8xK1a',
    ]);

    $dump = i4Dump();
    expect(AuditEntry::query()->count())->toBeGreaterThan(10);
    foreach ($secrets as $secret) {
        expect($dump)->not->toContain($secret);
    }
    expect($dump)->not->toMatch('/qc[scv][ar]_[A-Za-z0-9_-]{16,}|\$2[aby]\$|\$argon2|eyJ[A-Za-z0-9_-]{8,}\.eyJ/')
        ->and(i4Written())->not->toContain($otp);

    expect(AuditEntry::query()->where('action', 'staff_user.deactivated')->sole()->reason)->toBe('Leaked [redacted] in chat')
        ->and(AuditEntry::query()->where('action', 'integration.updated')->sole()->changes['note']['to'])->toBe('id token [redacted]');

    // The API answers carry nothing more than the table.
    $api = (string) i4Api(i4Api()->postJson('/admin/v1/auth/login', ['identifier' => $super->email, 'password' => StaffUserFactory::PASSWORD])->json('data.access_token'))
        ->getJson('/admin/v1/access/audit-log?per_page=100')->assertOk()->getContent();
    foreach ($secrets as $secret) {
        expect($api)->not->toContain($secret);
    }
});

it('scrubs secret-looking values but leaves normal text alone', function (): void {
    expect(AuditRedactor::scrub('Bearer qcsa_abcdefghijklmnop1234'))->toBe('[redacted]')
        ->and(AuditRedactor::scrub('refresh qcvr_ABCDEFGHIJKLMNOP_-12 used twice'))->toBe('refresh [redacted] used twice')
        ->and(AuditRedactor::scrub('hash $argon2id$v=19$m=65536,t=4,p=1$c2FsdA$aGFzaA end'))->toBe('hash [redacted] end')
        ->and(AuditRedactor::scrub('Moved to Pune store, qcsa_ is our token prefix'))->toBe('Moved to Pune store, qcsa_ is our token prefix')
        ->and(AuditRedactor::redact(['name' => ['from' => 'Ravi', 'to' => 'Ravi K'], 'otp' => '123456']))
        ->toBe(['name' => ['from' => 'Ravi', 'to' => 'Ravi K'], 'otp' => '[redacted]']);
});

// ---- Masking in the list (scope) ----------------------------------------------------------------

it('masks email and mobile in the list for everyone but super admin', function (): void {
    app(RecordAudit::class)->record('identity', 'staff_user.updated', 'staff_user', 'U1',
        ['email' => 'ravi@example.com', 'phone' => '+919876543210'], ['email' => 'ravi.k@example.com', 'phone' => '+919876500000']);

    $login = fn (StaffUser $u): string => i4Api()->postJson('/admin/v1/auth/login', ['identifier' => $u->email, 'password' => StaffUserFactory::PASSWORD])->json('data.access_token');

    $super = i4Api($login(i4Staff('super_admin')))->getJson('/admin/v1/access/audit-log?action=staff_user.*')->assertOk()->getContent();
    $admin = i4Api($login(i4Staff('admin')))->getJson('/admin/v1/access/audit-log?action=staff_user.*')->assertOk()->getContent();

    expect($super)->toContain('ravi.k@example.com', '+919876500000')
        ->and($admin)->not->toContain('ravi.k@example.com')->not->toContain('ravi@example.com')->not->toContain('9876500000')
        ->and($admin)->toContain('r****@example.com');
});

// ---- Retention (1 year online, then archive) -----------------------------------------------------

it('archives entries older than the retention period to the archive disk and audits the run', function (): void {
    Storage::fake('local');
    config(['identity.audit.archive_batch' => 2]);
    $audit = app(RecordAudit::class);

    $this->travelTo(now()->subDays(400));
    $old = [$audit->record('orders', 'order.cancelled', 'order', 'O1'), $audit->record('orders', 'order.cancelled', 'order', 'O2'),
        $audit->record('orders', 'order.cancelled', 'order', 'O3')];
    $this->travelBack();
    $recent = $audit->record('orders', 'order.cancelled', 'order', 'O4');

    $this->artisan('identity:archive-audit', ['--dry-run' => true])
        ->expectsOutputToContain('3 audit entries are older than')->assertSuccessful();
    expect(AuditEntry::query()->count())->toBe(4);

    $this->artisan('identity:archive-audit')->expectsOutputToContain('Archived 3 audit entries')->assertSuccessful();

    $files = Storage::disk('local')->allFiles('audit-archive');
    expect($files)->toHaveCount(2);
    $archived = collect($files)->flatMap(fn (string $f): array => array_map(
        fn (string $line): string => json_decode($line, true)['id'],
        array_filter(explode("\n", (string) gzdecode((string) Storage::disk('local')->get($f)))),
    ))->all();
    expect($archived)->toEqualCanonicalizing($old)
        ->and(AuditEntry::query()->pluck('id')->all())->toContain($recent)->not->toContain($old[0]);

    $run = AuditEntry::query()->where('action', 'audit.archived')->sole();
    expect($run->actor_id)->toBeNull()
        ->and($run->changes['entries']['to'])->toBe(3)
        ->and($run->changes['files']['to'])->toBe($files);

    // Nothing older left: a second run changes nothing and writes no new run entry.
    $this->artisan('identity:archive-audit')->expectsOutputToContain('Archived 0 audit entries')->assertSuccessful();
    expect(AuditEntry::query()->where('action', 'audit.archived')->count())->toBe(1);
});

it('defaults to one year, refuses less than 90 days and runs daily at 02:30 IST', function (): void {
    expect(config('identity.audit.retention_days'))->toBe(365);

    config(['identity.audit.retention_days' => 30]);
    expect(fn () => app(ArchiveOldAuditEntries::class)())->toThrow(InvalidArgumentException::class, 'at least 90');

    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $e): bool => str_contains((string) $e->command, 'identity:archive-audit'));
    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('30 2 * * *')
        ->and($event->timezone)->toBe('Asia/Kolkata');
});

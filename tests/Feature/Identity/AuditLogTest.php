<?php

declare(strict_types=1);

use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Identity\Domain\Models\AuditEntry;
use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffPasswordReset;
use App\Modules\Identity\Domain\Models\StaffUser;
use Database\Factories\StaffUserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/*
 * KAN-161 (IAM-B4): shared audit log. Entries for IAM writes, secrets never stored,
 * list/show endpoints with filters, scope and masking.
 */

uses(RefreshDatabase::class);

const AUDIT_DELHI = '01KCITYDELH00000000000000A';
const AUDIT_PUNE = '01KCITYPUNE00000000000000B';

function auditStaff(array $roles, string $level = 'platform', array $cities = [], array $stores = [], array $attributes = []): StaffUser
{
    $user = StaffUser::factory()->create([
        'scope_level' => $level, 'scope_city_ids' => $cities, 'scope_store_ids' => $stores, ...$attributes,
    ]);
    $user->roles()->attach(Role::query()->whereIn('code', $roles)->pluck('id')->all());

    return $user;
}

function auditApi(?string $token = null): TestCase
{
    app('auth')->forgetGuards();

    return $token === null ? test()->withoutToken() : test()->withToken($token);
}

function auditLogin(StaffUser $user): string
{
    return auditApi()->postJson('/admin/v1/auth/login', ['identifier' => $user->email, 'password' => StaffUserFactory::PASSWORD])
        ->assertOk()->json('data.access_token');
}

/** Every value stored anywhere in the audit table, as one string. */
function auditDump(): string
{
    return AuditEntry::query()->get()->map(fn (AuditEntry $e): string => json_encode($e->getAttributes()) ?: '')->implode("\n");
}

// ---- Writes for IAM (AC 1) ------------------------------------------------------------------

it('audits login, failed login, lockout and logout with ip, user agent and request id', function (): void {
    $user = auditStaff(['admin']);

    auditApi()->withHeader('User-Agent', 'AuditTest/1.0')
        ->postJson('/admin/v1/auth/login', ['identifier' => $user->email, 'password' => 'Wrong-password-1'])->assertUnauthorized();
    $token = auditLogin($user);
    auditApi($token)->postJson('/admin/v1/auth/logout')->assertNoContent();

    $entries = AuditEntry::query()->where('subject_id', $user->id)->orderBy('created_at')->orderBy('id')->get();
    expect($entries->pluck('action')->all())->toBe(['auth.login_failed', 'auth.login', 'auth.logout'])
        ->and($entries[0]->actor_id)->toBeNull()
        ->and($entries[0]->reason)->toBe('Wrong password')
        ->and($entries[0]->user_agent)->toBe('AuditTest/1.0')
        ->and($entries[0]->module)->toBe('identity')
        ->and($entries[0]->request_id)->toStartWith('req_')
        ->and($entries[1]->actor_id)->toBe($user->id)
        ->and($entries[1]->ip_address)->toBe('127.0.0.1');

    // The 5th wrong password in a row locks the account; that is audited too.
    $user->forceFill(['failed_login_attempts' => 4])->save();
    auditApi()->postJson('/admin/v1/auth/login', ['identifier' => $user->email, 'password' => 'Wrong-password-1'])->assertStatus(423);
    expect(AuditEntry::query()->where('action', 'auth.login_failed')->where('reason', 'like', '%locked for%')->exists())->toBeTrue();
});

it('audits staff user and role changes', function (): void {
    Notification::fake();
    $token = auditLogin(auditStaff(['super_admin']));

    $id = auditApi($token)->postJson('/admin/v1/access/users', ['name' => 'Ravi Kumar', 'email' => 'ravi@example.com', 'phone' => '9876543210'])
        ->assertCreated()->json('data.id');
    auditApi($token)->patchJson("/admin/v1/access/users/{$id}", ['name' => 'Ravi K', 'email' => 'ravi@example.com'])->assertOk();
    $roleId = auditApi($token)->postJson('/admin/v1/access/roles', ['name' => 'Auditors', 'scope_level' => 'platform', 'permissions' => ['access.audit.view']])
        ->assertCreated()->json('data.id');

    expect(AuditEntry::query()->where('subject_id', $id)->pluck('action')->all())->toContain('staff_user.created', 'staff_user.updated')
        ->and(AuditEntry::query()->where('subject_id', $roleId)->value('action'))->toBe('role.created');
});

// ---- No secrets (AC 2) -----------------------------------------------------------------------

it('never stores passwords or tokens, also from other modules through RecordAudit', function (): void {
    Notification::fake();
    $user = auditStaff(['admin']);
    $token = auditLogin($user);

    auditApi()->postJson('/admin/v1/auth/password/forgot', ['identifier' => $user->email]);
    $resetToken = 'reset-token-for-audit-test-0123456789';
    StaffPasswordReset::query()->where('staff_user_id', $user->id)->update(['token_hash' => hash('sha256', $resetToken)]);
    auditApi()->postJson('/admin/v1/auth/password/reset', ['token' => $resetToken, 'password' => 'Brand-New-Pass-42', 'password_confirmation' => 'Brand-New-Pass-42'])
        ->assertNoContent();

    app(RecordAudit::class)->record('payments', 'gateway.updated', 'gateway', 'razorpay',
        before: ['api_key' => 'rzp_old_secret', 'webhook_secret' => 'whsec_1', 'mode' => 'test'],
        after: ['api_key' => 'rzp_new_secret', 'webhook_secret' => 'whsec_2', 'mode' => 'live', 'meta' => ['otp' => '123456']]);

    $dump = auditDump();
    expect($dump)->not->toContain('Brand-New-Pass-42', StaffUserFactory::PASSWORD, $resetToken, $token,
        'rzp_old_secret', 'rzp_new_secret', 'whsec_', '123456', '$2y$', '$argon')
        ->and(AuditEntry::query()->where('action', 'auth.password_reset')->sole()->changes['password'])
        ->toEqual(['from' => '[redacted]', 'to' => '[redacted]']);

    $gateway = AuditEntry::query()->where('action', 'gateway.updated')->sole();
    expect($gateway->module)->toBe('payments')
        ->and($gateway->actor_id)->toBeNull()
        ->and($gateway->changes['mode'])->toEqual(['from' => 'test', 'to' => 'live'])
        ->and($gateway->changes['api_key'])->toEqual(['from' => '[redacted]', 'to' => '[redacted]']);
});

it('keeps audit entries append-only', function (): void {
    $id = app(RecordAudit::class)->record('catalog', 'product.updated', 'product', 'P1', ['price' => 100], ['price' => 90]);
    $entry = AuditEntry::query()->findOrFail($id);

    expect(fn () => $entry->update(['action' => 'x']))->toThrow(LogicException::class)
        ->and(fn () => $entry->delete())->toThrow(LogicException::class);
});

// ---- List and show (AC 3) --------------------------------------------------------------------

it('lists entries newest first with filters and cursor paging', function (): void {
    $admin = auditStaff(['super_admin']);
    $audit = app(RecordAudit::class);
    $audit->record('catalog', 'product.created', 'product', 'P1', after: ['name' => 'Milk']);
    $audit->record('catalog', 'product.updated', 'product', 'P1', ['price' => 100], ['price' => 90]);
    $audit->record('orders', 'order.cancelled', 'order', 'O1', reason: 'Customer asked');
    $this->travel(-10)->days();
    $audit->record('catalog', 'product.deleted', 'product', 'P2');
    $this->travelBack();
    $token = auditLogin($admin);

    $all = auditApi($token)->getJson('/admin/v1/access/audit-log?module=catalog')->assertOk();
    expect(array_column($all->json('data'), 'action'))->toBe(['product.updated', 'product.created'])
        ->and($all->json('data.0.changes'))->toEqual(['price' => ['from' => 100, 'to' => 90]])
        ->and($all->json('data.0.actor'))->toBeNull();

    expect(array_column(auditApi($token)->getJson('/admin/v1/access/audit-log?action=product.*&from='.now()->subDays(30)->toDateString())->json('data'), 'action'))
        ->toBe(['product.updated', 'product.created', 'product.deleted'])
        ->and(auditApi($token)->getJson('/admin/v1/access/audit-log?subject_type=order&subject_id=O1')->json('data.0.reason'))->toBe('Customer asked')
        ->and(auditApi($token)->getJson('/admin/v1/access/audit-log?actor_id=system&module=orders')->json('data'))->toHaveCount(1)
        ->and(auditApi($token)->getJson("/admin/v1/access/audit-log?actor_id={$admin->id}")->json('data.0.action'))->toBe('auth.login');

    $first = auditApi($token)->getJson('/admin/v1/access/audit-log?per_page=2')->assertOk();
    $cursor = $first->json('meta.next_cursor');
    expect($cursor)->toBeString();
    $second = auditApi($token)->getJson('/admin/v1/access/audit-log?per_page=2&cursor='.$cursor)->assertOk();
    expect(array_intersect(array_column($first->json('data'), 'id'), array_column($second->json('data'), 'id')))->toBeEmpty();

    auditApi($token)->getJson('/admin/v1/access/audit-log?from=2026-01-01&to=2026-06-01')
        ->assertStatus(400)->assertJsonPath('code', 'VALIDATION_FAILED');
});

it('shows an entry, masks email and mobile except for super admin', function (): void {
    $id = app(RecordAudit::class)->record('identity', 'staff_user.updated', 'staff_user', 'U1',
        ['email' => 'ravi@example.com', 'phone' => '9876543210'], ['email' => 'ravi.k@example.com', 'phone' => '9876500000']);

    $super = auditLogin(auditStaff(['super_admin']));
    expect(auditApi($super)->getJson("/admin/v1/access/audit-log/{$id}")->assertOk()->json('data.changes.email.to'))->toBe('ravi.k@example.com');

    $admin = auditLogin(auditStaff(['admin']));
    $shown = auditApi($admin)->getJson("/admin/v1/access/audit-log/{$id}")->assertOk();
    expect($shown->json('data.changes.email'))->toBe(['from' => 'r****@example.com', 'to' => 'r****@example.com'])
        ->and($shown->json('data.changes.phone.to'))->toBe('******0000')
        ->and($shown->json('data.actor'))->toBeNull()
        ->and($shown->json('data.module'))->toBe('identity');

    auditApi($admin)->getJson('/admin/v1/access/audit-log/01KZZZZZZZZZZZZZZZZZZZZZZZ')->assertNotFound();
});

it('scopes the log: city head sees only own-city entries, others get 404, no permission gets 403', function (): void {
    $audit = app(RecordAudit::class);
    $delhi = $audit->record('orders', 'order.cancelled', 'order', 'O1', cityId: AUDIT_DELHI);
    $pune = $audit->record('orders', 'order.cancelled', 'order', 'O2', cityId: AUDIT_PUNE);
    $store = $audit->record('inventory', 'stock.adjusted', 'stock', 'K1', cityId: AUDIT_DELHI, storeId: 'S1');
    $platform = $audit->record('identity', 'role.updated', 'role', 'R1');

    $cityHead = auditLogin(auditStaff(['city_head'], 'city', [AUDIT_DELHI]));
    expect(array_column(auditApi($cityHead)->getJson('/admin/v1/access/audit-log')->assertOk()->json('data'), 'id'))
        ->toEqualCanonicalizing([$delhi, $store]);
    auditApi($cityHead)->getJson("/admin/v1/access/audit-log/{$delhi}")->assertOk();
    auditApi($cityHead)->getJson("/admin/v1/access/audit-log/{$store}")->assertOk();
    auditApi($cityHead)->getJson("/admin/v1/access/audit-log/{$pune}")->assertNotFound();
    auditApi($cityHead)->getJson("/admin/v1/access/audit-log/{$platform}")->assertNotFound();

    $support = auditLogin(auditStaff(['support']));
    auditApi($support)->getJson('/admin/v1/access/audit-log')->assertForbidden();
    auditApi()->getJson('/admin/v1/access/audit-log')->assertUnauthorized();
});

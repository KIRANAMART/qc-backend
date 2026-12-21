<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Auth;

use App\Modules\Identity\Application\Audit\AuditTrail;
use App\Modules\Identity\Domain\Models\StaffSession;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * POST /admin/v1/auth/login: check the password, count failures, lock after 5 wrong tries
 * (15 minutes), then open a session with an access + refresh token.
 * Audited (KAN-161): auth.login, and auth.login_failed for a known account (reason: wrong password,
 * locked, disabled). Unknown identifiers are not logged: the typed text may be a password.
 */
final class LoginStaff
{
    private static ?string $dummyHash = null;

    public function __construct(
        private readonly TokenIssuer $tokens,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $identifier, string $password, bool $remember, ?string $ip, ?string $userAgent): IssuedTokens
    {
        $found = StaffIdentifier::findUser($identifier);

        if ($found === null) {
            // Same work as a real check, so response time does not reveal which accounts exist.
            Hash::check($password, self::$dummyHash ??= Hash::make('timing-equaliser'));

            throw StaffAuthException::invalidCredentials();
        }

        // Count the attempt in its own transaction so the counter is saved even when we throw.
        $result = DB::transaction(function () use ($found, $password): StaffUser|StaffAuthException {
            /** @var StaffUser $user */
            $user = StaffUser::query()->lockForUpdate()->findOrFail($found->id);

            if ($user->isLocked()) {
                $this->audit->change(null, 'auth.login_failed', 'staff_user', $user->id, [], 'Account locked');

                return StaffAuthException::locked((int) now()->diffInSeconds($user->locked_until, true));
            }

            if (! Hash::check($password, $user->password)) {
                return $this->recordFailure($user);
            }

            if (! $user->isActive()) {
                $this->audit->change(null, 'auth.login_failed', 'staff_user', $user->id, [], 'Account not active');

                return StaffAuthException::disabled();
            }

            $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => null, 'last_login_at' => now()]);

            if (Hash::needsRehash($user->password)) {
                $user->password = $password;
            }

            $user->save();

            return $user;
        });

        if ($result instanceof StaffAuthException) {
            throw $result;
        }

        return DB::transaction(function () use ($result, $remember, $ip, $userAgent): IssuedTokens {
            $days = (int) config($remember ? 'identity.staff.remember_session_days' : 'identity.staff.session_days');

            $session = StaffSession::query()->create([
                'staff_user_id' => $result->id,
                'remember' => $remember,
                'ip_address' => $ip,
                'user_agent' => $userAgent === null ? null : mb_substr($userAgent, 0, 255),
                'last_used_at' => now(),
                'expires_at' => now()->addDays($days),
            ]);

            $this->audit->change($result, 'auth.login', 'staff_user', $result->id, [
                'session' => ['from' => null, 'to' => $session->id],
            ]);

            return $this->tokens->issue($session);
        });
    }

    private function recordFailure(StaffUser $user): StaffAuthException
    {
        $attempts = $user->failed_login_attempts + 1;
        $lockMinutes = (int) config('identity.staff.lockout_minutes');

        if ($attempts >= (int) config('identity.staff.max_failed_logins')) {
            $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => now()->addMinutes($lockMinutes)])->save();
            $this->audit->change(null, 'auth.login_failed', 'staff_user', $user->id, [], "Wrong password, account locked for {$lockMinutes} minutes");

            return StaffAuthException::locked($lockMinutes * 60);
        }

        $user->forceFill(['failed_login_attempts' => $attempts])->save();
        $this->audit->change(null, 'auth.login_failed', 'staff_user', $user->id, [], 'Wrong password');

        return StaffAuthException::invalidCredentials();
    }
}

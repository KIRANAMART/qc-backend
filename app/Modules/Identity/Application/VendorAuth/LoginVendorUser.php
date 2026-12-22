<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorAuth;

use App\Modules\Identity\Contracts\ChecksVendorStatus;
use App\Modules\Identity\Domain\Models\VendorSession;
use App\Modules\Identity\Domain\Models\VendorUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * POST /vendor/v1/auth/login: mobile or email + password. Same rules as staff login (IAM-W6):
 * 5 wrong passwords lock the account for 15 minutes; a suspended vendor blocks all its users.
 */
final class LoginVendorUser
{
    private static ?string $dummyHash = null;

    public function __construct(
        private readonly VendorTokenIssuer $tokens,
        private readonly ChecksVendorStatus $vendors,
        private readonly VendorAudit $audit,
    ) {}

    public function __invoke(string $identifier, string $password, bool $remember, ?string $ip, ?string $userAgent): VendorTokens
    {
        $found = VendorIdentifier::findUser($identifier);

        if ($found === null) {
            // Same work as a real check, so response time does not reveal which accounts exist.
            Hash::check($password, self::$dummyHash ??= Hash::make('timing-equaliser'));

            throw VendorAuthException::invalidCredentials();
        }

        // Count the attempt in its own transaction so the counter is saved even when we throw.
        $result = DB::transaction(function () use ($found, $password): VendorUser|VendorAuthException {
            /** @var VendorUser $user */
            $user = VendorUser::query()->lockForUpdate()->findOrFail($found->id);

            if ($user->isLocked()) {
                return VendorAuthException::locked((int) now()->diffInSeconds($user->locked_until, true));
            }

            if (! Hash::check($password, $user->password)) {
                return $this->recordFailure($user);
            }

            if (! $user->isActive()) {
                return VendorAuthException::disabled();
            }

            if (! $this->vendors->isActive($user->vendor_id)) {
                return VendorAuthException::vendorSuspended();
            }

            $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => null, 'last_login_at' => now()]);
            if (Hash::needsRehash($user->password)) {
                $user->password = $password;
            }
            $user->save();

            return $user;
        });

        if ($result instanceof VendorAuthException) {
            throw $result;
        }

        return DB::transaction(function () use ($result, $remember, $ip, $userAgent): VendorTokens {
            $days = (int) config($remember ? 'identity.vendor.remember_session_days' : 'identity.vendor.session_days');

            $session = VendorSession::query()->create([
                'vendor_user_id' => $result->id,
                'remember' => $remember,
                'ip_address' => $ip,
                'user_agent' => $userAgent === null ? null : mb_substr($userAgent, 0, 255),
                'last_used_at' => now(),
                'expires_at' => now()->addDays($days),
            ]);
            $session->setRelation('vendorUser', $result);

            $this->audit->record($result, 'vendor_auth.login', $result, after: ['session' => $session->id]);

            return $this->tokens->issue($session);
        });
    }

    private function recordFailure(VendorUser $user): VendorAuthException
    {
        $attempts = $user->failed_login_attempts + 1;
        $lockMinutes = (int) config('identity.vendor.lockout_minutes');

        if ($attempts >= (int) config('identity.vendor.max_failed_logins')) {
            $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => now()->addMinutes($lockMinutes)])->save();
            $this->audit->record(null, 'vendor_auth.login_failed', $user, reason: "Wrong password, account locked for {$lockMinutes} minutes");

            return VendorAuthException::locked($lockMinutes * 60);
        }

        $user->forceFill(['failed_login_attempts' => $attempts])->save();

        return VendorAuthException::invalidCredentials();
    }
}

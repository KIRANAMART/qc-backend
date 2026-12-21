<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorAuth;

use App\Modules\Identity\Domain\Enums\VendorUserStatus;
use App\Modules\Identity\Domain\Models\VendorPasswordReset;
use App\Modules\Identity\Domain\Models\VendorSession;
use App\Modules\Identity\Domain\Models\VendorUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * POST /vendor/v1/auth/password/reset: set a password with a link token (forgot password or invite).
 * The link works once; the new password may not match the last 3; every session is signed out and a
 * lockout is lifted. An invited user becomes active.
 */
final class ResetVendorPassword
{
    public function __construct(private readonly VendorAudit $audit) {}

    public function __invoke(string $token, string $password): void
    {
        DB::transaction(function () use ($token, $password): void {
            $reset = VendorPasswordReset::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->first();

            if ($reset === null || ! $reset->isUsable()) {
                throw VendorAuthException::invalidResetToken();
            }

            /** @var VendorUser $user */
            $user = VendorUser::query()->lockForUpdate()->findOrFail($reset->vendor_user_id);

            if ($user->status === VendorUserStatus::Inactive) {
                throw VendorAuthException::invalidResetToken();
            }

            $history = [$user->password, ...$user->password_history];
            $keep = (int) config('identity.vendor.password_history');

            foreach (array_slice($history, 0, $keep) as $oldHash) {
                if (Hash::check($password, $oldHash)) {
                    throw ValidationException::withMessages([
                        'password' => "Choose a password you have not used for your last {$keep} passwords.",
                    ]);
                }
            }

            $wasStatus = $user->status;
            $user->password = $password;
            $user->forceFill([
                'password_history' => array_slice($history, 0, $keep - 1),
                'password_changed_at' => now(),
                'failed_login_attempts' => 0,
                'locked_until' => null,
                'status' => VendorUserStatus::Active,
            ])->save();

            $reset->forceFill(['used_at' => now()])->save();

            $this->audit->record($user, 'vendor_auth.password_reset', $user,
                ['password' => 'old', 'status' => $wasStatus->value],
                ['password' => 'new', 'status' => $user->status->value]);

            $user->sessions()->whereNull('revoked_at')->get()
                ->each(fn (VendorSession $session) => $session->revoke(VendorSession::REVOKED_PASSWORD_RESET));
        });
    }
}

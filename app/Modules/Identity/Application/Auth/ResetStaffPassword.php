<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Auth;

use App\Modules\Identity\Application\Audit\AuditTrail;
use App\Modules\Identity\Domain\Enums\StaffStatus;
use App\Modules\Identity\Domain\Models\StaffPasswordReset;
use App\Modules\Identity\Domain\Models\StaffSession;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * POST /admin/v1/auth/password/reset: set a new password with a reset link token.
 * The link works once; the new password may not match the last 3; every session is signed out
 * and a lockout is lifted. The same link type finishes an invite (KAN-159): an invited user becomes active.
 */
final class ResetStaffPassword
{
    public function __construct(private readonly AuditTrail $audit) {}

    public function __invoke(string $token, string $password): void
    {
        DB::transaction(function () use ($token, $password): void {
            $reset = StaffPasswordReset::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->first();

            if ($reset === null || ! $reset->isUsable()) {
                throw StaffAuthException::invalidResetToken();
            }

            /** @var StaffUser $user */
            $user = StaffUser::query()->lockForUpdate()->findOrFail($reset->staff_user_id);
            $history = [$user->password, ...$user->password_history];
            $keep = (int) config('identity.staff.password_history');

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
                'status' => $user->status === StaffStatus::Invited ? StaffStatus::Active : $user->status,
            ])->save();

            $reset->forceFill(['used_at' => now()])->save();

            // The password itself is redacted by AuditTrail; only "it changed" is kept.
            $changes = ['password' => ['from' => 'old', 'to' => 'new']];
            if ($wasStatus !== $user->status) {
                $changes['status'] = ['from' => $wasStatus->value, 'to' => $user->status->value];
            }
            $this->audit->change($user, 'auth.password_reset', 'staff_user', $user->id, $changes);

            $user->sessions()->whereNull('revoked_at')->get()
                ->each(fn (StaffSession $session) => $session->revoke(StaffSession::REVOKED_PASSWORD_RESET));
        });
    }
}

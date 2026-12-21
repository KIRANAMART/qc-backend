<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Auth;

use App\Modules\Identity\Domain\Models\StaffPasswordReset;
use App\Modules\Identity\Infrastructure\Notifications\StaffPasswordResetNotification;
use Illuminate\Support\Str;

/**
 * POST /admin/v1/auth/password/forgot: email a single-use reset link (30 minutes).
 * The caller always gets the same answer, so it cannot learn which accounts exist.
 */
final class SendStaffPasswordResetLink
{
    public function __invoke(string $identifier): void
    {
        $user = StaffIdentifier::findUser($identifier);

        if ($user === null || ! $user->isActive()) {
            return;
        }

        $plain = Str::random(64);

        // Only the newest link works.
        StaffPasswordReset::query()->where('staff_user_id', $user->id)->whereNull('used_at')->delete();
        StaffPasswordReset::query()->create([
            'staff_user_id' => $user->id,
            'token_hash' => hash('sha256', $plain),
            'expires_at' => now()->addMinutes((int) config('identity.staff.password_reset_minutes')),
        ]);

        $user->notify(new StaffPasswordResetNotification($plain));
    }
}

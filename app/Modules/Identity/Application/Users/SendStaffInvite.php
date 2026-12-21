<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Users;

use App\Modules\Identity\Domain\Models\StaffPasswordReset;
use App\Modules\Identity\Domain\Models\StaffUser;
use App\Modules\Identity\Infrastructure\Notifications\StaffInviteNotification;
use Illuminate\Support\Str;

/**
 * Emails a set-password link (48 h, single use). The link is a password reset token, so the admin web
 * finishes it with POST /admin/v1/auth/password/reset, which also makes an invited user active.
 */
final class SendStaffInvite
{
    public function __invoke(StaffUser $user): void
    {
        $plain = Str::random(64);

        StaffPasswordReset::query()->where('staff_user_id', $user->id)->whereNull('used_at')->delete();
        StaffPasswordReset::query()->create([
            'staff_user_id' => $user->id,
            'token_hash' => hash('sha256', $plain),
            'expires_at' => now()->addHours((int) config('identity.staff.invite_hours')),
        ]);

        // Sent after commit so a rolled-back create never emails a link.
        $user->notify((new StaffInviteNotification($plain))->afterCommit());
    }
}

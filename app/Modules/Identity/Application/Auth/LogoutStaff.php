<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Auth;

use App\Modules\Identity\Application\Audit\AuditTrail;
use App\Modules\Identity\Domain\Models\StaffSession;
use Illuminate\Support\Facades\DB;

/** POST /admin/v1/auth/logout: end this device's session (all its tokens stop working). */
final class LogoutStaff
{
    public function __construct(private readonly AuditTrail $audit) {}

    public function __invoke(StaffSession $session): void
    {
        DB::transaction(function () use ($session): void {
            $session->revoke(StaffSession::REVOKED_LOGOUT);
            $this->audit->change($session->staffUser, 'auth.logout', 'staff_user', $session->staff_user_id, [
                'session' => ['from' => $session->id, 'to' => null],
            ]);
        });
    }
}

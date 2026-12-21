<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Auth;

use App\Modules\Identity\Domain\Models\StaffSession;

/** POST /admin/v1/auth/logout: end this device's session (all its tokens stop working). */
final class LogoutStaff
{
    public function __invoke(StaffSession $session): void
    {
        $session->revoke(StaffSession::REVOKED_LOGOUT);
    }
}

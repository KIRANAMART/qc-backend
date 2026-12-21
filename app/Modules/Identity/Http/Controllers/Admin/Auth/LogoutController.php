<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Auth;

use App\Modules\Identity\Application\Auth\LogoutStaff;
use App\Modules\Identity\Infrastructure\Auth\StaffTokenGuard;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * @tags Auth
 */
final class LogoutController
{
    /**
     * Logout.
     *
     * Ends the current session: its access and refresh tokens stop working.
     */
    public function __invoke(Request $request, LogoutStaff $logout): Response
    {
        $logout(StaffTokenGuard::currentSession($request));

        return response()->noContent();
    }
}

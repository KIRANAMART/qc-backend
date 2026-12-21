<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Vendor\Auth;

use App\Modules\Identity\Application\VendorAuth\LogoutVendorUser;
use App\Modules\Identity\Infrastructure\Auth\VendorTokenGuard;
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
     * Ends the current session (this device only): its access and refresh tokens stop working.
     */
    public function __invoke(Request $request, LogoutVendorUser $logout): Response
    {
        $logout(VendorTokenGuard::currentSession($request));

        return response()->noContent();
    }
}

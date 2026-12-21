<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Auth;

use App\Modules\Identity\Domain\Models\CustomerSession;
use App\Modules\Identity\Infrastructure\Auth\CustomerTokenGuard;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * @tags Auth
 */
final class LogoutController
{
    /**
     * Sign out this device.
     *
     * Ends the session of the access token; other devices stay signed in.
     */
    public function __invoke(Request $request): Response
    {
        CustomerTokenGuard::currentSession($request)->revoke(CustomerSession::REVOKED_LOGOUT);

        return response()->noContent();
    }
}

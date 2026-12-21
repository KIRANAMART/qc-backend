<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Vendor\Auth;

use App\Modules\Identity\Application\VendorAuth\ResetVendorPassword;
use App\Modules\Identity\Http\Requests\Vendor\Auth\ResetPasswordRequest;
use Illuminate\Http\Response;

/**
 * @tags Auth
 */
final class ResetPasswordController
{
    /**
     * Reset or set password.
     *
     * Sets a new password with the token from the SMS/email link (forgot password or staff invite).
     * Signs out every session and lifts a lockout. 400 RESET_TOKEN_INVALID when the link is used or expired.
     *
     * @unauthenticated
     */
    public function __invoke(ResetPasswordRequest $request, ResetVendorPassword $reset): Response
    {
        $reset($request->string('token')->toString(), $request->string('password')->toString());

        return response()->noContent();
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Auth;

use App\Modules\Identity\Application\CustomerAuth\Email\ResetCustomerPassword;
use App\Modules\Identity\Http\Requests\Customer\Auth\ResetPasswordRequest;
use Illuminate\Http\Response;

/**
 * @tags Auth
 */
final class ResetPasswordController
{
    /**
     * Set a new password.
     *
     * Token from the reset link (single use). Confirms the email, lifts a lockout and signs out every device.
     * Invalid or expired link: 400 LINK_INVALID.
     *
     * @unauthenticated
     */
    public function __invoke(ResetPasswordRequest $request, ResetCustomerPassword $reset): Response
    {
        $reset($request->string('token')->toString(), $request->string('password')->toString());

        return response()->noContent();
    }
}

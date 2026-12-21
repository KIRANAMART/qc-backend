<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Auth;

use App\Modules\Identity\Application\CustomerAuth\VerifyCustomerOtp;
use App\Modules\Identity\Http\Requests\Customer\Auth\VerifyOtpRequest;
use App\Modules\Identity\Http\Resources\CustomerTokensResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Auth
 */
final class VerifyOtpController
{
    /**
     * Sign in with the OTP.
     *
     * Creates the account on first sign-in (no separate sign up; `is_new_customer` = true).
     * Wrong code: 400 OTP_INVALID; expired or used: 400 OTP_EXPIRED; 5 wrong codes lock the number for 15 minutes (423 OTP_LOCKED).
     * With `google_link_token` the Google account from POST /auth/google is linked to this account.
     *
     * @unauthenticated
     */
    public function __invoke(VerifyOtpRequest $request, VerifyCustomerOtp $verify): JsonResponse
    {
        $tokens = $verify(
            phone: $request->string('phone')->toString(),
            code: $request->string('code')->toString(),
            googleLinkToken: $request->filled('google_link_token') ? $request->string('google_link_token')->toString() : null,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return (new CustomerTokensResource($tokens))->response()->setStatusCode(200);
    }
}

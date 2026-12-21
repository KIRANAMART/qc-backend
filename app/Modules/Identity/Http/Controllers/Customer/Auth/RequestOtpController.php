<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Auth;

use App\Modules\Identity\Application\CustomerAuth\RequestCustomerOtp;
use App\Modules\Identity\Http\Requests\Customer\Auth\RequestOtpRequest;
use App\Modules\Identity\Http\Resources\OtpSentResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Auth
 */
final class RequestOtpController
{
    /**
     * Send a login code (OTP).
     *
     * SMS with a 6-digit code, valid 5 minutes. A new code after 30 s (429 OTP_RESEND_TOO_SOON),
     * at most 3 resends in 15 minutes (429 OTP_RESEND_LIMIT), 5 codes per number and 20 per IP per hour (429).
     * A number locked after 5 wrong codes gets 423 OTP_LOCKED.
     *
     * @unauthenticated
     */
    public function __invoke(RequestOtpRequest $request, RequestCustomerOtp $requestOtp): JsonResponse
    {
        $sent = $requestOtp($request->string('phone')->toString());

        return (new OtpSentResource($sent))->response()->setStatusCode(202);
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Vendor\Registration;

use App\Modules\Identity\Contracts\ConfirmsApplicantMobile;
use App\Modules\Partners\Http\Requests\Vendor\Registration\RequestRegistrationCodeRequest;
use App\Modules\Partners\Http\Resources\RegistrationCodeSentResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Vendor registration
 */
final class RequestRegistrationCodeController
{
    /**
     * Send a code to register or to come back.
     *
     * SMS with a 6-digit code, valid 5 minutes. A new code after 30 s (429 OTP_RESEND_TOO_SOON), at most 3
     * resends in 15 minutes (429 OTP_RESEND_LIMIT), 5 codes per number and 20 per IP per hour (429). A number
     * locked after 5 wrong codes gets 423 OTP_LOCKED. The answer never tells if the number is a vendor.
     *
     * @unauthenticated
     */
    public function __invoke(RequestRegistrationCodeRequest $request, ConfirmsApplicantMobile $mobile): JsonResponse
    {
        return (new RegistrationCodeSentResource($mobile->sendCode($request->phone())))->response()->setStatusCode(202);
    }
}

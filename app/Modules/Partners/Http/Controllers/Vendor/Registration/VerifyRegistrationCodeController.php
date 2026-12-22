<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Vendor\Registration;

use App\Modules\Partners\Application\Registration\OpenApplication;
use App\Modules\Partners\Http\Requests\Vendor\Registration\VerifyRegistrationCodeRequest;
use App\Modules\Partners\Http\Resources\OpenedApplicationResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Vendor registration
 */
final class VerifyRegistrationCodeController
{
    /**
     * Start or open the application with the code.
     *
     * Starts an application, or opens the one this number has (is_new = false). Wrong code: 400 OTP_INVALID;
     * expired or used: 400 OTP_EXPIRED; 5 wrong codes lock the number for 15 minutes (423 OTP_LOCKED). A number
     * that has a vendor login gets 409 VENDOR_LOGIN_EXISTS.
     *
     * @unauthenticated
     */
    public function __invoke(VerifyRegistrationCodeRequest $request, OpenApplication $open): JsonResponse
    {
        $opened = $open($request->phone(), (string) $request->validated('code'), $request->ip(), $request->userAgent());

        return (new OpenedApplicationResource($opened))->response()->setStatusCode(200);
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Vendor\Auth;

use App\Modules\Identity\Application\VendorAuth\SendVendorPasswordResetLink;
use App\Modules\Identity\Http\Requests\Vendor\Auth\ForgotPasswordRequest;
use App\Modules\Identity\Http\Resources\MessageResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Auth
 */
final class ForgotPasswordController
{
    /**
     * Forgot password.
     *
     * Sends a single-use reset link by SMS (and email if the account has one), valid 30 minutes.
     * Always answers 202, whether or not the account exists. Limited to 3 requests per hour per mobile/email.
     *
     * @unauthenticated
     */
    public function __invoke(ForgotPasswordRequest $request, SendVendorPasswordResetLink $send): JsonResponse
    {
        $send($request->string('identifier')->toString());

        return (new MessageResource('If an account exists, we have sent a reset link to its mobile number.'))
            ->response()
            ->setStatusCode(202);
    }
}

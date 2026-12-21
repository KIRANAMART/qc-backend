<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Auth;

use App\Modules\Identity\Application\CustomerAuth\Email\SendCustomerPasswordResetLink;
use App\Modules\Identity\Http\Requests\Customer\Auth\EmailRequest;
use App\Modules\Identity\Http\Resources\MessageResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Auth
 */
final class ForgotPasswordController
{
    /**
     * Email a password reset link.
     *
     * Single-use link, valid 30 minutes. Same answer for every email.
     * Also lets an OTP or Google account that has an email add a password.
     *
     * @unauthenticated
     */
    public function __invoke(EmailRequest $request, SendCustomerPasswordResetLink $send): JsonResponse
    {
        $send($request->string('email')->toString());

        return (new MessageResource('If this email has an account, we sent a link to reset the password.'))
            ->response()
            ->setStatusCode(202);
    }
}

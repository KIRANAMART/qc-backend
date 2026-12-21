<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Auth;

use App\Modules\Identity\Application\CustomerAuth\Email\ResendCustomerEmailVerification;
use App\Modules\Identity\Http\Requests\Customer\Auth\EmailRequest;
use App\Modules\Identity\Http\Resources\MessageResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Auth
 */
final class ResendEmailVerificationController
{
    /**
     * Send the confirm link again.
     *
     * Same answer for every email, so it does not reveal which accounts exist.
     *
     * @unauthenticated
     */
    public function __invoke(EmailRequest $request, ResendCustomerEmailVerification $resend): JsonResponse
    {
        $resend($request->string('email')->toString());

        return (new MessageResource('If this email has an account that is not confirmed yet, we sent a new link.'))
            ->response()
            ->setStatusCode(202);
    }
}

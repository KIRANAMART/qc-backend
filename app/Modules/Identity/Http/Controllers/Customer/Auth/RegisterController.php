<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Auth;

use App\Modules\Identity\Application\CustomerAuth\Email\RegisterCustomerByEmail;
use App\Modules\Identity\Http\Requests\Customer\Auth\RegisterRequest;
use App\Modules\Identity\Http\Resources\MessageResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Auth
 */
final class RegisterController
{
    /**
     * Create an account with email and password.
     *
     * Sends a confirm link (24 h); email login works after it is opened.
     * An email that already has an account: 409 EMAIL_TAKEN.
     *
     * @unauthenticated
     */
    public function __invoke(RegisterRequest $request, RegisterCustomerByEmail $register): JsonResponse
    {
        $register(
            email: $request->string('email')->toString(),
            password: $request->string('password')->toString(),
            name: $request->filled('name') ? $request->string('name')->toString() : null,
        );

        return (new MessageResource('We sent a link to your email. Open it to confirm your account.'))
            ->response()
            ->setStatusCode(201);
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Auth;

use App\Modules\Identity\Application\CustomerAuth\Email\LoginCustomerByEmail;
use App\Modules\Identity\Http\Requests\Customer\Auth\LoginRequest;
use App\Modules\Identity\Http\Resources\CustomerTokensResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Auth
 */
final class LoginController
{
    /**
     * Sign in with email and password.
     *
     * 5 wrong passwords lock the account for 15 minutes (423 ACCOUNT_LOCKED).
     * Email not confirmed yet: 403 EMAIL_NOT_VERIFIED.
     *
     * @unauthenticated
     */
    public function __invoke(LoginRequest $request, LoginCustomerByEmail $login): JsonResponse
    {
        $tokens = $login(
            email: $request->string('email')->toString(),
            password: $request->string('password')->toString(),
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return (new CustomerTokensResource($tokens))->response()->setStatusCode(200);
    }
}

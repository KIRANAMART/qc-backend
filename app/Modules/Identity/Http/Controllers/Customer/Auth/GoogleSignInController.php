<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Auth;

use App\Modules\Identity\Application\CustomerAuth\Google\SignInCustomerWithGoogle;
use App\Modules\Identity\Http\Requests\Customer\Auth\GoogleSignInRequest;
use App\Modules\Identity\Http\Resources\CustomerTokensResource;
use App\Modules\Identity\Http\Resources\GooglePhoneRequiredResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Auth
 */
final class GoogleSignInController
{
    /**
     * Sign in with Google.
     *
     * 200 + tokens when the Google account (or its verified email) belongs to an account.
     * 202 `phone_required` for a new Google account: verify a mobile with OTP and send `google_link_token` to otp/verify.
     * Bad token: 401 GOOGLE_TOKEN_INVALID; Google sign-in off: 503 GOOGLE_SIGN_IN_UNAVAILABLE.
     *
     * @unauthenticated
     */
    public function __invoke(GoogleSignInRequest $request, SignInCustomerWithGoogle $signIn): JsonResponse
    {
        $result = $signIn($request->string('id_token')->toString(), $request->ip(), $request->userAgent());

        if ($result->tokens === null) {
            return (new GooglePhoneRequiredResource($result))->response()->setStatusCode(202);
        }

        return (new CustomerTokensResource($result->tokens))->response()->setStatusCode(200);
    }
}

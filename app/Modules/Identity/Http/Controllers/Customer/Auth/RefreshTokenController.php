<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Auth;

use App\Modules\Identity\Application\CustomerAuth\RefreshCustomerSession;
use App\Modules\Identity\Http\Requests\Customer\Auth\RefreshTokenRequest;
use App\Modules\Identity\Http\Resources\CustomerTokensResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Auth
 */
final class RefreshTokenController
{
    /**
     * Refresh the session.
     *
     * New access + refresh token; the session moves 30 days ahead. A refresh token works once:
     * reuse signs the device out (401 REFRESH_TOKEN_REUSED).
     *
     * @unauthenticated
     */
    public function __invoke(RefreshTokenRequest $request, RefreshCustomerSession $refresh): JsonResponse
    {
        $tokens = $refresh($request->string('refresh_token')->toString());

        return (new CustomerTokensResource($tokens))->response()->setStatusCode(200);
    }
}

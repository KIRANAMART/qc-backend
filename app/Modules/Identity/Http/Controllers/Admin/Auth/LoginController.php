<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Auth;

use App\Modules\Identity\Application\Access\ResolvesStaffAccess;
use App\Modules\Identity\Application\Auth\LoginStaff;
use App\Modules\Identity\Http\Requests\Admin\Auth\LoginRequest;
use App\Modules\Identity\Http\Resources\StaffTokensResource;
use Illuminate\Http\JsonResponse;

/**
 * @tags Auth
 */
final class LoginController
{
    /**
     * Staff login.
     *
     * Email or mobile + password. Returns a 15-minute access token and a refresh token.
     * 5 wrong passwords in a row lock the account for 15 minutes (423 ACCOUNT_LOCKED).
     *
     * @unauthenticated
     */
    public function __invoke(LoginRequest $request, LoginStaff $login, ResolvesStaffAccess $access): JsonResponse
    {
        $tokens = $login(
            identifier: $request->string('identifier')->toString(),
            password: $request->string('password')->toString(),
            remember: $request->boolean('remember'),
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return (new StaffTokensResource($tokens, $access->for($tokens->session->staffUser)))
            ->response()
            ->setStatusCode(200);
    }
}

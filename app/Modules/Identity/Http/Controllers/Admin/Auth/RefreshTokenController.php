<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Auth;

use App\Modules\Identity\Application\Access\ResolvesStaffAccess;
use App\Modules\Identity\Application\Auth\RefreshStaffSession;
use App\Modules\Identity\Http\Requests\Admin\Auth\RefreshTokenRequest;
use App\Modules\Identity\Http\Resources\StaffTokensResource;

/**
 * @tags Auth
 */
final class RefreshTokenController
{
    /**
     * Refresh tokens.
     *
     * Swaps a refresh token for a new access + refresh token. Each refresh token works once;
     * reusing one signs the session out (401 REFRESH_TOKEN_REUSED).
     *
     * @unauthenticated
     */
    public function __invoke(RefreshTokenRequest $request, RefreshStaffSession $refresh, ResolvesStaffAccess $access): StaffTokensResource
    {
        $tokens = $refresh($request->string('refresh_token')->toString());

        return new StaffTokensResource($tokens, $access->for($tokens->session->staffUser));
    }
}

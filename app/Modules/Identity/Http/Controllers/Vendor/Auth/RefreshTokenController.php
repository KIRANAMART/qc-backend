<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Vendor\Auth;

use App\Modules\Identity\Application\VendorAuth\RefreshVendorSession;
use App\Modules\Identity\Http\Requests\Vendor\Auth\RefreshTokenRequest;
use App\Modules\Identity\Http\Resources\VendorTokensResource;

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
    public function __invoke(RefreshTokenRequest $request, RefreshVendorSession $refresh): VendorTokensResource
    {
        return new VendorTokensResource($refresh($request->string('refresh_token')->toString()));
    }
}

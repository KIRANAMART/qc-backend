<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Vendor\Auth;

use App\Modules\Identity\Application\VendorAuth\LoginVendorUser;
use App\Modules\Identity\Http\Requests\Vendor\Auth\LoginRequest;
use App\Modules\Identity\Http\Resources\VendorTokensResource;

/**
 * @tags Auth
 */
final class LoginController
{
    /**
     * Vendor login.
     *
     * Mobile number or email + password. Returns a 15-minute access token and a refresh token.
     * 5 wrong passwords in a row lock the account for 15 minutes (423 ACCOUNT_LOCKED);
     * 403 ACCOUNT_DISABLED for a deactivated user, 403 VENDOR_SUSPENDED when the store is suspended.
     *
     * @unauthenticated
     */
    public function __invoke(LoginRequest $request, LoginVendorUser $login): VendorTokensResource
    {
        return new VendorTokensResource($login(
            identifier: $request->string('identifier')->toString(),
            password: $request->string('password')->toString(),
            remember: $request->boolean('remember'),
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        ));
    }
}

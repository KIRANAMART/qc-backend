<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Customer\Auth;

use App\Modules\Identity\Application\CustomerAuth\Email\VerifyCustomerEmail;
use App\Modules\Identity\Http\Requests\Customer\Auth\TokenRequest;
use Illuminate\Http\Response;

/**
 * @tags Auth
 */
final class VerifyEmailController
{
    /**
     * Confirm the email.
     *
     * Token from the confirm link (single use, 24 h). Invalid or expired: 400 LINK_INVALID.
     *
     * @unauthenticated
     */
    public function __invoke(TokenRequest $request, VerifyCustomerEmail $verify): Response
    {
        $verify($request->string('token')->toString());

        return response()->noContent();
    }
}

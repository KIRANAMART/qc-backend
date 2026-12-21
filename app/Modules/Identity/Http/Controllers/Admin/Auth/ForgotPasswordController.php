<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin\Auth;

use App\Modules\Identity\Application\Auth\SendStaffPasswordResetLink;
use App\Modules\Identity\Http\Requests\Admin\Auth\ForgotPasswordRequest;
use Illuminate\Http\JsonResponse;

/**
 * @tags Auth
 */
final class ForgotPasswordController
{
    /**
     * Forgot password.
     *
     * Emails a single-use reset link (valid 30 minutes). Always answers 202, whether or not
     * the account exists. Limited to 3 requests per hour per email/mobile.
     *
     * @unauthenticated
     */
    public function __invoke(ForgotPasswordRequest $request, SendStaffPasswordResetLink $send): JsonResponse
    {
        $send($request->string('identifier')->toString());

        return response()->json([
            'message' => 'If an account exists, we have sent a reset link to its email address.',
        ], 202);
    }
}

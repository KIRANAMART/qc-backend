<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Auth;

use App\Http\Api\ProblemException;

/** Staff login and session errors with their problem+json codes. */
final class StaffAuthException extends ProblemException
{
    public static function invalidCredentials(): self
    {
        return new self(401, 'INVALID_CREDENTIALS', 'The email/mobile or password is incorrect.');
    }

    public static function locked(int $retryAfterSeconds): self
    {
        $minutes = max(1, (int) ceil($retryAfterSeconds / 60));

        return new self(423, 'ACCOUNT_LOCKED', "Too many wrong passwords. Try again in {$minutes} minutes or reset your password.", [
            'Retry-After' => (string) $retryAfterSeconds,
        ]);
    }

    public static function disabled(): self
    {
        return new self(403, 'ACCOUNT_DISABLED', 'This account is deactivated. Contact your administrator.');
    }

    public static function invalidRefreshToken(): self
    {
        return new self(401, 'INVALID_REFRESH_TOKEN', 'Your session has ended. Sign in again.');
    }

    public static function refreshTokenReused(): self
    {
        return new self(401, 'REFRESH_TOKEN_REUSED', 'This session was signed out for safety. Sign in again.');
    }

    public static function invalidResetToken(): self
    {
        return new self(400, 'RESET_TOKEN_INVALID', 'This reset link is invalid or has expired. Request a new one.');
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorAuth;

use App\Http\Api\ProblemException;

/** Vendor login and session errors with their problem+json codes (same codes as staff login). */
final class VendorAuthException extends ProblemException
{
    public static function invalidCredentials(): self
    {
        return new self(401, 'INVALID_CREDENTIALS', 'The mobile/email or password is incorrect.');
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
        return new self(403, 'ACCOUNT_DISABLED', 'This account is deactivated. Contact your store owner.');
    }

    public static function vendorSuspended(): self
    {
        return new self(403, 'VENDOR_SUSPENDED', 'This store is suspended. Contact KiranaMart support.');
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
        return new self(400, 'RESET_TOKEN_INVALID', 'This link is invalid or has expired. Request a new one.');
    }
}

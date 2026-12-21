<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth;

use App\Http\Api\ProblemException;

/** Customer login errors with their problem+json codes (doc 07). */
final class CustomerAuthException extends ProblemException
{
    public static function otpResendTooSoon(int $retryAfterSeconds): self
    {
        return new self(429, 'OTP_RESEND_TOO_SOON', "Wait {$retryAfterSeconds} seconds before asking for a new code.", [
            'Retry-After' => (string) $retryAfterSeconds,
        ]);
    }

    public static function otpResendLimit(int $retryAfterSeconds): self
    {
        $minutes = max(1, (int) ceil($retryAfterSeconds / 60));

        return new self(429, 'OTP_RESEND_LIMIT', "Too many codes asked for this number. Try again in {$minutes} minutes.", [
            'Retry-After' => (string) $retryAfterSeconds,
        ]);
    }

    public static function otpLocked(int $retryAfterSeconds): self
    {
        $minutes = max(1, (int) ceil($retryAfterSeconds / 60));

        return new self(423, 'OTP_LOCKED', "Too many wrong codes. Try again in {$minutes} minutes.", [
            'Retry-After' => (string) $retryAfterSeconds,
        ]);
    }

    public static function otpInvalid(int $attemptsLeft): self
    {
        return new self(400, 'OTP_INVALID', "The code is incorrect. {$attemptsLeft} attempts left.");
    }

    public static function otpExpired(): self
    {
        return new self(400, 'OTP_EXPIRED', 'The code has expired. Ask for a new one.');
    }

    public static function invalidCredentials(): self
    {
        return new self(401, 'INVALID_CREDENTIALS', 'The email or password is incorrect.');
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
        return new self(403, 'ACCOUNT_DISABLED', 'This account is blocked. Contact customer support.');
    }

    public static function emailNotVerified(): self
    {
        return new self(403, 'EMAIL_NOT_VERIFIED', 'Confirm your email first: open the link we sent you, or ask for a new one.');
    }

    public static function emailTaken(): self
    {
        return new self(409, 'EMAIL_TAKEN', 'This email already has an account. Sign in, or reset your password.');
    }

    public static function phoneTaken(): self
    {
        return new self(409, 'PHONE_TAKEN', 'This mobile number belongs to another account. Sign in with OTP on that number.');
    }

    public static function invalidLink(): self
    {
        return new self(400, 'LINK_INVALID', 'This link is invalid or has expired. Ask for a new one.');
    }

    public static function invalidGoogleToken(): self
    {
        return new self(401, 'GOOGLE_TOKEN_INVALID', 'Google sign-in failed. Try again.');
    }

    public static function googleUnavailable(): self
    {
        return new self(503, 'GOOGLE_SIGN_IN_UNAVAILABLE', 'Google sign-in is not available right now. Use your mobile number.');
    }

    public static function invalidRefreshToken(): self
    {
        return new self(401, 'INVALID_REFRESH_TOKEN', 'Your session has ended. Sign in again.');
    }

    public static function refreshTokenReused(): self
    {
        return new self(401, 'REFRESH_TOKEN_REUSED', 'This session was signed out for safety. Sign in again.');
    }
}

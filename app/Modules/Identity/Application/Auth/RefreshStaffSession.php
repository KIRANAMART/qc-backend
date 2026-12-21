<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Auth;

use App\Modules\Identity\Domain\Enums\TokenType;
use App\Modules\Identity\Domain\Models\StaffSession;
use App\Modules\Identity\Domain\Models\StaffSessionToken;
use Illuminate\Support\Facades\DB;

/**
 * POST /admin/v1/auth/refresh: swap a refresh token for a new access + refresh token.
 * A refresh token works once. Using it again means it was stolen or copied, so the
 * whole session is revoked (refresh token reuse detection).
 */
final class RefreshStaffSession
{
    public function __construct(private readonly TokenIssuer $tokens) {}

    public function __invoke(string $refreshToken): IssuedTokens
    {
        $result = DB::transaction(function () use ($refreshToken): IssuedTokens|StaffAuthException {
            $token = StaffSessionToken::query()
                ->where('token_hash', StaffSessionToken::hash($refreshToken))
                ->where('type', TokenType::Refresh->value)
                ->lockForUpdate()
                ->first();

            if ($token === null) {
                return StaffAuthException::invalidRefreshToken();
            }

            $session = $token->session;

            if ($token->used_at !== null) {
                $session->revoke(StaffSession::REVOKED_REFRESH_REUSE);

                return StaffAuthException::refreshTokenReused();
            }

            if (! $session->isUsable() || $token->expires_at->isPast() || ! $session->staffUser->isActive()) {
                return StaffAuthException::invalidRefreshToken();
            }

            $idleMinutes = (int) config('identity.staff.idle_timeout_minutes');

            if (! $session->remember && $session->last_used_at->lt(now()->subMinutes($idleMinutes))) {
                $session->revoke(StaffSession::REVOKED_IDLE);

                return StaffAuthException::invalidRefreshToken();
            }

            $token->forceFill(['used_at' => now()])->save();
            $session->forceFill(['last_used_at' => now()])->save();

            return $this->tokens->issue($session);
        });

        if ($result instanceof StaffAuthException) {
            throw $result;
        }

        return $result;
    }
}

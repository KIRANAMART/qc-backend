<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorAuth;

use App\Modules\Identity\Contracts\ChecksVendorStatus;
use App\Modules\Identity\Domain\Enums\TokenType;
use App\Modules\Identity\Domain\Models\VendorSession;
use App\Modules\Identity\Domain\Models\VendorSessionToken;
use Illuminate\Support\Facades\DB;

/**
 * POST /vendor/v1/auth/refresh: swap a refresh token for a new pair. A refresh token works once;
 * using it again revokes the whole session (reuse detection). Idle sessions end after 8 hours
 * unless "Remember me" was ticked.
 */
final class RefreshVendorSession
{
    public function __construct(
        private readonly VendorTokenIssuer $tokens,
        private readonly ChecksVendorStatus $vendors,
    ) {}

    public function __invoke(string $refreshToken): VendorTokens
    {
        $result = DB::transaction(function () use ($refreshToken): VendorTokens|VendorAuthException {
            $token = VendorSessionToken::query()
                ->where('token_hash', VendorSessionToken::hash($refreshToken))
                ->where('type', TokenType::Refresh->value)
                ->lockForUpdate()
                ->first();

            if ($token === null) {
                return VendorAuthException::invalidRefreshToken();
            }

            $session = $token->session;

            if ($token->used_at !== null) {
                $session->revoke(VendorSession::REVOKED_REFRESH_REUSE);

                return VendorAuthException::refreshTokenReused();
            }

            $user = $session->vendorUser;

            if (! $session->isUsable() || $token->expires_at->isPast() || ! $user->isActive()) {
                return VendorAuthException::invalidRefreshToken();
            }

            if (! $this->vendors->isActive($user->vendor_id)) {
                return VendorAuthException::vendorSuspended();
            }

            $idleMinutes = (int) config('identity.vendor.idle_timeout_minutes');
            if (! $session->remember && $session->last_used_at->lt(now()->subMinutes($idleMinutes))) {
                $session->revoke(VendorSession::REVOKED_IDLE);

                return VendorAuthException::invalidRefreshToken();
            }

            $token->forceFill(['used_at' => now()])->save();
            $session->forceFill(['last_used_at' => now()])->save();

            return $this->tokens->issue($session);
        });

        if ($result instanceof VendorAuthException) {
            throw $result;
        }

        return $result;
    }
}

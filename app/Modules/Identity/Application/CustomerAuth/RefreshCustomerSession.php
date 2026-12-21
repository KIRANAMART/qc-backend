<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth;

use App\Modules\Identity\Domain\Enums\TokenType;
use App\Modules\Identity\Domain\Models\CustomerSession;
use App\Modules\Identity\Domain\Models\CustomerSessionToken;
use Illuminate\Support\Facades\DB;

/**
 * POST /customer/v1/auth/refresh: swap a refresh token for a new pair and move the session
 * 30 days ahead (rolling). A refresh token works once; reuse revokes the whole session.
 */
final class RefreshCustomerSession
{
    public function __construct(private readonly CustomerTokenIssuer $issuer) {}

    public function __invoke(string $refreshToken): CustomerTokens
    {
        $result = DB::transaction(function () use ($refreshToken): CustomerTokens|CustomerAuthException {
            $token = CustomerSessionToken::query()
                ->where('token_hash', CustomerSessionToken::hash($refreshToken))
                ->where('type', TokenType::Refresh->value)
                ->lockForUpdate()
                ->first();

            if ($token === null) {
                return CustomerAuthException::invalidRefreshToken();
            }

            $session = $token->session;

            if ($token->used_at !== null) {
                $session->revoke(CustomerSession::REVOKED_REFRESH_REUSE);

                return CustomerAuthException::refreshTokenReused();
            }

            if (! $session->isUsable() || $token->expires_at->isPast() || ! $session->customer->isActive()) {
                return CustomerAuthException::invalidRefreshToken();
            }

            $token->forceFill(['used_at' => now()])->save();
            $session->forceFill([
                'last_used_at' => now(),
                'expires_at' => now()->addDays((int) config('identity.customer.session_days')),
            ])->save();

            return $this->issuer->issue($session);
        });

        if ($result instanceof CustomerAuthException) {
            throw $result;
        }

        return $result;
    }
}

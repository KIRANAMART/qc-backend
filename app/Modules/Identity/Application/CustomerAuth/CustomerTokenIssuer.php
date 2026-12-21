<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\CustomerAuth;

use App\Modules\Identity\Domain\Enums\TokenType;
use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Identity\Domain\Models\CustomerSession;
use App\Modules\Identity\Domain\Models\CustomerSessionToken;
use Illuminate\Support\Carbon;

/**
 * Opens customer sessions and creates their tokens (login, refresh).
 * Access token 15 minutes; refresh token lives as long as the 30-day rolling session.
 */
final class CustomerTokenIssuer
{
    /** Every successful sign-in (OTP, email, Google) ends here. */
    public function startSession(Customer $customer, ?string $ip, ?string $userAgent, bool $isNewCustomer = false): CustomerTokens
    {
        $customer->forceFill(['failed_login_attempts' => 0, 'locked_until' => null, 'last_login_at' => now()])->save();

        $session = CustomerSession::query()->create([
            'customer_id' => $customer->id,
            'ip_address' => $ip,
            'user_agent' => $userAgent === null ? null : mb_substr($userAgent, 0, 255),
            'last_used_at' => now(),
            'expires_at' => now()->addDays((int) config('identity.customer.session_days')),
        ]);
        $session->setRelation('customer', $customer);

        return $this->issue($session, $isNewCustomer);
    }

    public function issue(CustomerSession $session, bool $isNewCustomer = false): CustomerTokens
    {
        $accessExpiresAt = now()->addMinutes((int) config('identity.customer.access_token_minutes'));
        $refreshExpiresAt = $session->expires_at->copy();

        return new CustomerTokens(
            session: $session,
            accessToken: $this->create($session, TokenType::Access, $accessExpiresAt),
            accessTokenExpiresAt: $accessExpiresAt,
            refreshToken: $this->create($session, TokenType::Refresh, $refreshExpiresAt),
            refreshTokenExpiresAt: $refreshExpiresAt,
            isNewCustomer: $isNewCustomer,
        );
    }

    private function create(CustomerSession $session, TokenType $type, Carbon $expiresAt): string
    {
        $plain = CustomerSessionToken::prefix($type).rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

        CustomerSessionToken::query()->create([
            'customer_session_id' => $session->id,
            'type' => $type,
            'token_hash' => CustomerSessionToken::hash($plain),
            'expires_at' => $expiresAt,
        ]);

        return $plain;
    }
}

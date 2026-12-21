<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Auth;

use App\Modules\Identity\Domain\Enums\TokenType;
use App\Modules\Identity\Domain\Models\Customer;
use App\Modules\Identity\Domain\Models\CustomerSession;
use App\Modules\Identity\Domain\Models\CustomerSessionToken;
use Illuminate\Http\Request;

/**
 * Guard driver "customer-token" (config/auth.php guard "customer"): reads "Authorization: Bearer <access token>"
 * and returns the customer when the token, its session and the account are still valid. Routes use "auth:customer".
 */
final class CustomerTokenGuard
{
    public const SESSION_ATTRIBUTE = 'identity.customer_session';

    public function __invoke(Request $request): ?Customer
    {
        $plain = $request->bearerToken();

        if ($plain === null || ! str_starts_with($plain, CustomerSessionToken::ACCESS_PREFIX)) {
            return null;
        }

        $token = CustomerSessionToken::query()
            ->where('token_hash', CustomerSessionToken::hash($plain))
            ->where('type', TokenType::Access->value)
            ->first();

        if ($token === null || $token->expires_at->isPast()) {
            return null;
        }

        $session = $token->session;
        $customer = $session->customer;

        if (! $session->isUsable() || ! $customer->isActive()) {
            return null;
        }

        $request->attributes->set(self::SESSION_ATTRIBUTE, $session);

        return $customer;
    }

    public static function currentSession(Request $request): CustomerSession
    {
        $session = $request->attributes->get(self::SESSION_ATTRIBUTE);

        if (! $session instanceof CustomerSession) {
            throw new \LogicException('No customer session on this request; is the route behind auth:customer?');
        }

        return $session;
    }
}

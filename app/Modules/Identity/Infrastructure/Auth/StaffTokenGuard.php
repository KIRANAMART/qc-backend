<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Auth;

use App\Modules\Identity\Domain\Enums\TokenType;
use App\Modules\Identity\Domain\Models\StaffSession;
use App\Modules\Identity\Domain\Models\StaffSessionToken;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Http\Request;

/**
 * Guard driver "staff-token" (config/auth.php guard "staff"): reads "Authorization: Bearer <access token>"
 * and returns the staff user when the token, its session and the account are all still valid.
 * Routes use middleware "auth:staff". The session is kept on the request for logout.
 */
final class StaffTokenGuard
{
    public const SESSION_ATTRIBUTE = 'identity.staff_session';

    public function __invoke(Request $request): ?StaffUser
    {
        $plain = $request->bearerToken();

        if ($plain === null || ! str_starts_with($plain, TokenType::Access->prefix())) {
            return null;
        }

        $token = StaffSessionToken::findByToken($plain, TokenType::Access);

        if ($token === null || $token->expires_at->isPast()) {
            return null;
        }

        $session = $token->session;
        $user = $session->staffUser;

        if (! $session->isUsable() || ! $user->isActive()) {
            return null;
        }

        $request->attributes->set(self::SESSION_ATTRIBUTE, $session);

        return $user;
    }

    public static function currentSession(Request $request): StaffSession
    {
        $session = $request->attributes->get(self::SESSION_ATTRIBUTE);

        if (! $session instanceof StaffSession) {
            throw new \LogicException('No staff session on this request; is the route behind auth:staff?');
        }

        return $session;
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Auth;

use App\Modules\Identity\Application\VendorAuth\ChecksVendorStatus;
use App\Modules\Identity\Domain\Enums\TokenType;
use App\Modules\Identity\Domain\Models\VendorSession;
use App\Modules\Identity\Domain\Models\VendorSessionToken;
use App\Modules\Identity\Domain\Models\VendorUser;
use Illuminate\Http\Request;

/**
 * Guard driver "vendor-token" (config/auth.php guard "vendor"): reads "Authorization: Bearer <access token>"
 * and returns the vendor user when the token, its session, the account and the vendor are all still valid.
 * Routes use "auth:vendor". The vendor id always comes from this user, never from the client.
 */
final class VendorTokenGuard
{
    public const SESSION_ATTRIBUTE = 'identity.vendor_session';

    public function __invoke(Request $request): ?VendorUser
    {
        $plain = $request->bearerToken();

        if ($plain === null || ! str_starts_with($plain, VendorSessionToken::ACCESS_PREFIX)) {
            return null;
        }

        $token = VendorSessionToken::query()
            ->where('token_hash', VendorSessionToken::hash($plain))
            ->where('type', TokenType::Access->value)
            ->first();

        if ($token === null || $token->expires_at->isPast()) {
            return null;
        }

        $session = $token->session;
        $user = $session->vendorUser;

        if (! $session->isUsable() || ! $user->isActive() || ! app(ChecksVendorStatus::class)->isActive($user->vendor_id)) {
            return null;
        }

        $request->attributes->set(self::SESSION_ATTRIBUTE, $session);

        return $user;
    }

    public static function currentSession(Request $request): VendorSession
    {
        $session = $request->attributes->get(self::SESSION_ATTRIBUTE);

        if (! $session instanceof VendorSession) {
            throw new \LogicException('No vendor session on this request; is the route behind auth:vendor?');
        }

        return $session;
    }
}

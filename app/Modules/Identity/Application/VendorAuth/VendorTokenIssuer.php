<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\VendorAuth;

use App\Modules\Identity\Domain\Enums\TokenType;
use App\Modules\Identity\Domain\Models\VendorSession;
use App\Modules\Identity\Domain\Models\VendorSessionToken;
use Illuminate\Support\Carbon;

/** Creates the access and refresh token of a vendor session (login and refresh). */
final class VendorTokenIssuer
{
    public function issue(VendorSession $session): VendorTokens
    {
        $accessExpiresAt = now()->addMinutes((int) config('identity.vendor.access_token_minutes'));
        $refreshExpiresAt = now()->addDays((int) config('identity.vendor.refresh_token_days'))->min($session->expires_at);

        return new VendorTokens(
            session: $session,
            accessToken: $this->create($session, TokenType::Access, $accessExpiresAt),
            accessTokenExpiresAt: $accessExpiresAt,
            refreshToken: $this->create($session, TokenType::Refresh, $refreshExpiresAt),
            refreshTokenExpiresAt: $refreshExpiresAt,
        );
    }

    private function create(VendorSession $session, TokenType $type, Carbon $expiresAt): string
    {
        $plain = VendorSessionToken::prefix($type).rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

        VendorSessionToken::query()->create([
            'vendor_session_id' => $session->id,
            'type' => $type,
            'token_hash' => VendorSessionToken::hash($plain),
            'expires_at' => $expiresAt,
        ]);

        return $plain;
    }
}

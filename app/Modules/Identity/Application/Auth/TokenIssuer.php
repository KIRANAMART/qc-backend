<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Auth;

use App\Modules\Identity\Domain\Enums\TokenType;
use App\Modules\Identity\Domain\Models\StaffSession;
use App\Modules\Identity\Domain\Models\StaffSessionToken;
use Illuminate\Support\Carbon;

/** Creates the access and refresh token of a session (used by login and refresh). */
final class TokenIssuer
{
    public function issue(StaffSession $session): IssuedTokens
    {
        $accessExpiresAt = now()->addMinutes((int) config('identity.staff.access_token_minutes'));
        $refreshExpiresAt = now()->addDays((int) config('identity.staff.refresh_token_days'))->min($session->expires_at);

        return new IssuedTokens(
            session: $session,
            accessToken: $this->create($session, TokenType::Access, $accessExpiresAt),
            accessTokenExpiresAt: $accessExpiresAt,
            refreshToken: $this->create($session, TokenType::Refresh, $refreshExpiresAt),
            refreshTokenExpiresAt: $refreshExpiresAt,
        );
    }

    private function create(StaffSession $session, TokenType $type, Carbon $expiresAt): string
    {
        $plain = $type->prefix().rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

        StaffSessionToken::query()->create([
            'staff_session_id' => $session->id,
            'type' => $type,
            'token_hash' => StaffSessionToken::hash($plain),
            'expires_at' => $expiresAt,
        ]);

        return $plain;
    }
}

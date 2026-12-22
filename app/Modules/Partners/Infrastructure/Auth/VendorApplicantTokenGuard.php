<?php

declare(strict_types=1);

namespace App\Modules\Partners\Infrastructure\Auth;

use App\Modules\Partners\Domain\Models\VendorApplicantSession;
use Illuminate\Http\Request;

/**
 * Guard driver "vendor-applicant-token" (config/auth.php guard "vendor-applicant"): the session of a business
 * that registers. The vendor portal guard does not know these tokens, and this one knows no portal tokens.
 */
final class VendorApplicantTokenGuard
{
    public function __invoke(Request $request): ?VendorApplicantSession
    {
        $plain = $request->bearerToken();
        if ($plain === null || ! str_starts_with($plain, VendorApplicantSession::TOKEN_PREFIX)) {
            return null;
        }

        $session = VendorApplicantSession::query()->where('token_hash', VendorApplicantSession::hash($plain))->first();
        if ($session === null || ! $session->isUsable((int) config('partners.registration.session_idle_minutes'))) {
            return null;
        }

        // Once a minute is exact enough for "8 hours idle".
        if ($session->last_used_at->copy()->addMinute()->isPast()) {
            $session->forceFill(['last_used_at' => now()])->save();
        }

        return $session;
    }
}

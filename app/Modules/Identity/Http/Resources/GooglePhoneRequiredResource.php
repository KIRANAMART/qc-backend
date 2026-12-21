<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Application\CustomerAuth\Google\GoogleSignInResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * New Google account: ask for the mobile, send an OTP, then call otp/verify with google_link_token.
 *
 * @property GoogleSignInResult $resource
 */
final class GooglePhoneRequiredResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            /** @var 'phone_required' */
            'status' => 'phone_required',
            'google_link_token' => (string) $this->resource->linkToken,
            'google_link_token_expires_at' => $this->resource->linkTokenExpiresAt?->toIso8601String(),
            'email' => $this->resource->google?->email,
            'name' => $this->resource->google?->name,
        ];
    }
}

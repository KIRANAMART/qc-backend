<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Identity\Contracts\MobileCodeSent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property MobileCodeSent $resource */
final class RegistrationCodeSentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'phone' => $this->resource->phone,
            'expires_at' => $this->resource->expiresAt->toIso8601String(),
            // Show "Send a new code" from this time (30 s).
            'resend_available_at' => $this->resource->resendAvailableAt->toIso8601String(),
            'resends_left' => $this->resource->resendsLeft,
        ];
    }
}

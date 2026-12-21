<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Application\CustomerAuth\OtpSent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property OtpSent $resource */
final class OtpSentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'phone' => $this->resource->phone,
            'expires_at' => $this->resource->expiresAt->toIso8601String(),
            // Show "Resend code" from this time (30 s).
            'resend_available_at' => $this->resource->resendAvailableAt->toIso8601String(),
            'resends_left' => $this->resource->resendsLeft,
        ];
    }
}

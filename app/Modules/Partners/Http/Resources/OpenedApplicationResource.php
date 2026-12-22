<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Partners\Application\Registration\OpenedApplication;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The application session. The vendor portal keeps the token in an httpOnly cookie only.
 *
 * @property OpenedApplication $resource
 */
final class OpenedApplicationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            /** @var 'Bearer' */
            'token_type' => 'Bearer',
            /** @var string Opens only this vendor's application, never the portal. Ends after 8 hours without a request. */
            'access_token' => $this->resource->token,
            'expires_at' => $this->resource->session->expires_at->toIso8601String(),
            /** @var bool false = "Welcome back". */
            'is_new' => $this->resource->isNew,
            'application' => new OwnApplicationResource($this->resource->detail),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Application\Access\StaffAccess;
use App\Modules\Identity\Application\Auth\IssuedTokens;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Token pair after login or refresh. The admin web keeps both tokens in httpOnly cookies only.
 *
 * @property IssuedTokens $resource
 */
final class StaffTokensResource extends JsonResource
{
    public function __construct(IssuedTokens $tokens, private readonly StaffAccess $access)
    {
        parent::__construct($tokens);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            /** @var 'Bearer' */
            'token_type' => 'Bearer',
            'access_token' => $this->resource->accessToken,
            'access_token_expires_at' => $this->resource->accessTokenExpiresAt->toIso8601String(),
            'refresh_token' => $this->resource->refreshToken,
            'refresh_token_expires_at' => $this->resource->refreshTokenExpiresAt->toIso8601String(),
            'user' => new StaffProfileResource($this->resource->session->staffUser, $this->access),
        ];
    }
}

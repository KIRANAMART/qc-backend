<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Application\CustomerAuth\CustomerTokens;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Token pair after sign-in or refresh. Web keeps them in httpOnly cookies, the app in secure storage.
 *
 * @property CustomerTokens $resource
 */
final class CustomerTokensResource extends JsonResource
{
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
            // True when this sign-in created the account: show "complete profile".
            'is_new_customer' => $this->resource->isNewCustomer,
            'user' => new CustomerProfileResource($this->resource->session->customer),
        ];
    }
}

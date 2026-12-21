<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Domain\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The signed-in customer.
 *
 * @property Customer $resource
 */
final class CustomerProfileResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            // +91XXXXXXXXXX; null for an email or Google account until a mobile is verified.
            'phone' => $this->resource->phone,
            'email' => $this->resource->email,
            'email_verified' => $this->resource->email_verified_at !== null,
            'has_password' => $this->resource->password !== null,
            'google_linked' => $this->resource->google_sub !== null,
            // False until the customer saves the "complete profile" step once (it can be skipped).
            'profile_completed' => $this->resource->profile_completed_at !== null,
            'created_at' => $this->resource->created_at->toIso8601String(),
        ];
    }
}

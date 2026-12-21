<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Domain\Models\VendorUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A vendor staff member as the owner and managers see them on the Staff page (IAM-W6).
 *
 * @property VendorUser $resource
 */
final class VendorStaffResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'phone' => $this->resource->phone,
            'email' => $this->resource->email,
            /** @var 'owner'|'manager'|'packer' */
            'role' => $this->resource->role->value,
            /** @var 'invited'|'active'|'inactive' */
            'status' => $this->resource->status->value,
            'last_login_at' => $this->resource->last_login_at?->toIso8601String(),
            'invited_at' => $this->resource->invited_at?->toIso8601String(),
            'deactivated_at' => $this->resource->deactivated_at?->toIso8601String(),
            'deactivation_reason' => $this->resource->deactivation_reason,
            'created_at' => $this->resource->created_at->toIso8601String(),
            'updated_at' => $this->resource->updated_at->toIso8601String(),
        ];
    }
}

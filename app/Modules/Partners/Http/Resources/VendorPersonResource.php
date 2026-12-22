<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Resources;

use App\Modules\Identity\Contracts\VendorPerson;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A login of a vendor, as our staff see it.
 *
 * @property VendorPerson $resource
 */
final class VendorPersonResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            /** @var 'owner'|'manager'|'packer' */
            'role' => $this->resource->role,
            /** @var string Always masked. */
            'phone' => Masked::phone($this->resource->phone),
            /** @var 'invited'|'active'|'inactive' */
            'status' => $this->resource->status,
            /** @var bool Only for invited: the set-password link no longer works. */
            'invite_expired' => $this->resource->inviteExpired,
            'last_login_at' => $this->resource->lastLoginAt?->toIso8601String(),
        ];
    }
}

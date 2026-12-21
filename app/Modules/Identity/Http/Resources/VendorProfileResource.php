<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Domain\Models\VendorUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The signed-in vendor user: profile, role, permissions and vendor. The portal builds its menu from
 * permissions (packers have no staff.view, so no Staff page).
 *
 * @property VendorUser $resource
 */
final class VendorProfileResource extends JsonResource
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
            /** @var list<string> */
            'permissions' => $this->resource->role->permissions(),
            'vendor' => [
                'id' => $this->resource->vendor_id,
            ],
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Domain\Models\Role;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A staff user as admins see them in Access > Staff users, with roles and data scope.
 *
 * @property StaffUser $resource
 */
final class StaffUserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'email' => $this->resource->email,
            'phone' => $this->resource->phone,
            /** @var 'invited'|'active'|'inactive' */
            'status' => $this->resource->status->value,
            'last_login_at' => $this->resource->last_login_at?->toIso8601String(),
            'invited_at' => $this->resource->invited_at?->toIso8601String(),
            'deactivated_at' => $this->resource->deactivated_at?->toIso8601String(),
            'deactivation_reason' => $this->resource->deactivation_reason,
            /** @var list<array{id: string, code: string, name: string}> */
            'roles' => $this->resource->roles->sortBy('name')->values()
                ->map(fn (Role $role): array => ['id' => $role->id, 'code' => $role->code, 'name' => $role->name])->all(),
            'scope' => [
                /** @var 'platform'|'city'|'stores' */
                'level' => $this->resource->scope_level->value,
                /** @var list<string> */
                'city_ids' => $this->resource->scope_city_ids,
                /** @var list<string> */
                'store_ids' => $this->resource->scope_store_ids,
            ],
            'created_at' => $this->resource->created_at->toIso8601String(),
            'updated_at' => $this->resource->updated_at->toIso8601String(),
        ];
    }
}

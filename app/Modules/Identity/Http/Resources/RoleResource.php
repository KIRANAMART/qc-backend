<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Domain\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A role in Access > Roles. permissions is only included on the detail endpoint.
 *
 * @property Role $resource
 */
final class RoleResource extends JsonResource
{
    public function __construct(Role $role, private readonly bool $withPermissions = false)
    {
        parent::__construct($role);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'code' => $this->resource->code,
            'name' => $this->resource->name,
            'description' => $this->resource->description,
            /** System roles are read-only (duplicate only). */
            'is_system' => $this->resource->is_system,
            /** @var 'platform'|'city'|'stores' */
            'scope_level' => $this->resource->scope_level->value,
            /** @var int */
            'users_count' => $this->resource->users_count ?? $this->resource->users()->count(),
            /** @var list<string> */
            'permissions' => $this->when($this->withPermissions, fn (): array => $this->resource->permissionCodes()),
            'created_at' => $this->resource->created_at->toIso8601String(),
            'updated_at' => $this->resource->updated_at->toIso8601String(),
        ];
    }
}

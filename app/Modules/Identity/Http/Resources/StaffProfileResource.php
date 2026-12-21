<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Resources;

use App\Modules\Identity\Application\Access\StaffAccess;
use App\Modules\Identity\Domain\Models\StaffUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The signed-in staff member: profile, roles, permissions and data scope.
 *
 * @property StaffUser $resource
 */
final class StaffProfileResource extends JsonResource
{
    public function __construct(StaffUser $user, private readonly StaffAccess $access)
    {
        parent::__construct($user);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'email' => $this->resource->email,
            'phone' => $this->resource->phone,
            'status' => $this->resource->status->value,
            'last_login_at' => $this->resource->last_login_at?->toIso8601String(),
            /** @var list<string> */
            'roles' => $this->access->roles,
            /** @var list<string> */
            'permissions' => $this->access->permissions,
            'scope' => [
                /** @var 'platform'|'city'|'stores' */
                'level' => $this->access->scopeLevel,
                /** @var list<string> */
                'city_ids' => $this->access->cityIds,
                /** @var list<string> */
                'store_ids' => $this->access->storeIds,
            ],
        ];
    }
}

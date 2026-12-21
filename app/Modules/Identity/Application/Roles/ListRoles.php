<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Roles;

use App\Modules\Identity\Domain\Models\Role;
use Illuminate\Database\Eloquent\Collection;

/** GET /admin/v1/access/roles: system roles first, then custom roles by name, with user counts. */
final class ListRoles
{
    /** @return Collection<int, Role> */
    public function __invoke(): Collection
    {
        return Role::query()->withCount('users')->orderByDesc('is_system')->orderBy('name')->get();
    }
}

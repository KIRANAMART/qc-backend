<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Admin\Roles;

use App\Modules\Identity\Domain\Models\Role;

final class UpdateRoleRequest extends RoleRequest
{
    protected function ignoreId(): ?string
    {
        $role = $this->route('role');

        return $role instanceof Role ? $role->id : null;
    }
}

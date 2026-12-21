<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Admin\Roles;

final class CreateRoleRequest extends RoleRequest
{
    protected function ignoreId(): ?string
    {
        return null;
    }
}

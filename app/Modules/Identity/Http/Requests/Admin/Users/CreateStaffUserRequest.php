<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Admin\Users;

final class CreateStaffUserRequest extends StaffUserRequest
{
    protected function ignoreId(): ?string
    {
        return null;
    }
}

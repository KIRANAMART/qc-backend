<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Admin\Users;

use App\Modules\Identity\Domain\Models\StaffUser;

final class UpdateStaffUserRequest extends StaffUserRequest
{
    protected function ignoreId(): ?string
    {
        $user = $this->route('staff_user');

        return $user instanceof StaffUser ? $user->id : null;
    }
}

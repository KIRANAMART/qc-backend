<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Vendor\Staff;

use App\Modules\Identity\Domain\Models\VendorUser;

final class UpdateVendorStaffRequest extends VendorStaffRequest
{
    protected function ignoreId(): ?string
    {
        $user = $this->route('vendor_user');

        return $user instanceof VendorUser ? $user->id : null;
    }
}

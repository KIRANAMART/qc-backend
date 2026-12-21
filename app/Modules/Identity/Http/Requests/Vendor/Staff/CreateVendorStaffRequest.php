<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests\Vendor\Staff;

final class CreateVendorStaffRequest extends VendorStaffRequest
{
    protected function ignoreId(): ?string
    {
        return null;
    }
}

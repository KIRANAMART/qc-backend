<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Brands;

use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Identity\Contracts\CurrentStaffMember;

/** The "Registered brand" tick, with who set it and when. */
final class RegisterBrand
{
    public function __construct(private readonly CurrentStaffMember $staff) {}

    public function mark(Brand $brand, bool $registered): void
    {
        if ($registered === ($brand->registered_at !== null)) {
            return;
        }

        $brand->registered_at = $registered ? now() : null;
        $brand->registered_by_id = $registered ? $this->staff->id() : null;
        $brand->registered_by_name = $registered ? $this->staff->name() : null;
    }
}

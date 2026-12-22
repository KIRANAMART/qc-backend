<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

/**
 * The vendor user behind the current request, for other modules (KAN-317): whose data, who made a change,
 * and may they see this field. Endpoints themselves are protected by the vendor.permission middleware.
 */
interface CurrentVendorUser
{
    /** Null for staff, jobs, commands and when nobody is signed in. */
    public function id(): ?string;

    public function name(): ?string;

    /** The vendor id always comes from here, never from the request. */
    public function vendorId(): ?string;

    /** False when nobody is signed in. */
    public function can(string $permission): bool;
}

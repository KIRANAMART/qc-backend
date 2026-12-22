<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Stores\Contracts\Cities\CitySummary;

/** One line of the vendors list. */
final readonly class VendorRow
{
    public function __construct(
        public Vendor $vendor,
        public ?CitySummary $city,
    ) {}
}

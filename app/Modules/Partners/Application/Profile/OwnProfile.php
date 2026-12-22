<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Profile;

use App\Modules\Identity\Contracts\VendorPerson;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Stores\Contracts\Cities\CitySummary;

/** The business profile page of the vendor portal. */
final readonly class OwnProfile
{
    public function __construct(
        public Vendor $vendor,
        public ?CitySummary $city,
        public ?VendorPerson $owner,
        /** Only the owner sees the owner's contact and the bank account. */
        public bool $showOwnerDetails,
    ) {}
}

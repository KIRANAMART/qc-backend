<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Identity\Contracts\VendorPerson;
use App\Modules\Partners\Domain\Models\Vendor;
use App\Modules\Stores\Contracts\Cities\CitySummary;

/** Everything the vendor page and the edit form show. */
final readonly class VendorDetail
{
    public function __construct(
        public Vendor $vendor,
        public ?CitySummary $city,
        public ?VendorPerson $owner,
        public int $openOrders,
        /** Sees full tax, licence and owner details. Everyone else gets them masked. */
        public bool $showPrivate,
    ) {}
}

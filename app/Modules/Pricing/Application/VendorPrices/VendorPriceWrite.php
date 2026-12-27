<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\VendorPrices;

use App\Modules\Catalog\Contracts\Listings\ListingSummary;
use App\Modules\Pricing\Domain\Models\VendorPrice;

/** The new price of a vendor listing. */
final readonly class VendorPriceWrite
{
    /** @param  VendorPrice|null  $row  as it is saved now */
    public function __construct(
        public ListingSummary $listing,
        public ?VendorPrice $row,
        public int $pricePaise,
    ) {}
}

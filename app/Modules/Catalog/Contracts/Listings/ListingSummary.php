<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\Listings;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;

/** What Pricing and Inventory need to know about a vendor listing. */
final readonly class ListingSummary
{
    /**
     * @param  string|null  $locationId  null = the vendor keeps its stock in our dark stores
     * @param  int|null  $mrpPaise  nobody may sell above it
     * @param  'up_to_mrp'|'mrp_only'|'max_discount'  $priceRule  of the brand
     */
    public function __construct(
        public string $id,
        public string $vendorId,
        public ?string $locationId,
        public string $productId,
        public string $packSizeId,
        /** "Toned milk, 500 ml" */
        public string $label,
        public ?int $mrpPaise,
        public string $priceRule,
        public ?int $maxDiscountPercent,
        public PackSize $packSize,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\Listings;

final readonly class ListingSearch
{
    /**
     * @param  string|null  $words  parts of the brand, name or size, or the start of a barcode
     * @param  string|null  $categoryId  with everything below it
     * @param  list<string>|null  $listingIds  only these
     */
    public function __construct(
        public ?string $locationId = null,
        public ?string $words = null,
        public ?string $categoryId = null,
        public ?string $packSizeId = null,
        public ?array $listingIds = null,
    ) {}
}

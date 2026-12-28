<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\Listings;

/** A vendor listing in a list, and what keeps it from being sold. */
final readonly class ListingState
{
    /**
     * @param  string|null  $locationId  null = the vendor keeps its stock in our dark stores
     * @param  bool  $paused  by the vendor
     * @param  'product'|'pack_size'|'brand'|'category'|'product_group'|'drug_licence'|null  $stoppedBecause  by us
     */
    public function __construct(
        public string $id,
        public ?string $locationId,
        public string $productId,
        public string $packSizeId,
        public bool $priced,
        public bool $paused,
        public ?string $stoppedBecause,
    ) {}

    public function stopped(): bool
    {
        return $this->stoppedBecause !== null;
    }
}

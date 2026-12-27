<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Domain\Models\VendorListing;

final readonly class SavedListings
{
    /**
     * @param  list<VendorListing>  $added
     * @param  list<VendorListing>  $alreadyThere
     */
    public function __construct(
        public array $added,
        public array $alreadyThere,
    ) {}

    /** @return list<string> */
    public function ids(): array
    {
        return array_map(fn (VendorListing $listing): string => $listing->id, [...$this->added, ...$this->alreadyThere]);
    }
}

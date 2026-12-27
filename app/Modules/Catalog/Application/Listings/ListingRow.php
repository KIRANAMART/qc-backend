<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Application\Media\ImageSummary;
use App\Modules\Catalog\Domain\Enums\ListingStatus;
use App\Modules\Catalog\Domain\Enums\ListingStop;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\VendorListing;

/** A listing with everything its row shows. */
final readonly class ListingRow
{
    /**
     * @param  string|null  $detail  what else tells this pack size apart, e.g. "Kesar"
     * @param  int|null  $pricePaise  null = no price yet
     * @param  int|null  $stock  null = never counted
     * @param  list<array{listing_id: string, location_id: string}>  $alsoAt  the same pack size at other locations
     */
    public function __construct(
        public VendorListing $listing,
        public Product $product,
        public ListingStatus $status,
        public ?ListingStop $stoppedBecause,
        public ?string $detail,
        public ?ImageSummary $image,
        public ?int $pricePaise,
        public ?int $stock,
        public array $alsoAt,
    ) {}
}

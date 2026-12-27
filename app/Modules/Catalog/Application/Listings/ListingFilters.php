<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Listings;

use App\Modules\Catalog\Domain\Enums\ListingStatus;

/** Tab, location, search and filter of "My products". */
final readonly class ListingFilters
{
    public function __construct(
        /** Null = all locations together. */
        public ?string $locationId = null,
        public ?ListingStatus $status = null,
        public ?string $search = null,
        /** With everything below it. */
        public ?string $categoryId = null,
        public int $perPage = 20,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorCatalog;

use App\Modules\Catalog\Domain\Models\ProductVariant;

/** A pack size a vendor can add. */
final readonly class CatalogPackSize
{
    /**
     * @param  string|null  $detail  what else tells it apart, e.g. "Kesar"
     * @param  list<array{listing_id: string, location_id: string|null}>  $listings  where the vendor sells it
     */
    public function __construct(
        public ProductVariant $packSize,
        public ?string $detail,
        public array $listings,
    ) {}
}

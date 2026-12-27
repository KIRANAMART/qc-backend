<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Quotes;

use App\Modules\Catalog\Contracts\Listings\Offer;
use App\Modules\Pricing\Domain\Models\StorePrice;
use App\Modules\Pricing\Domain\Models\VendorPrice;

final readonly class PriceRows
{
    /**
     * @param  array<string, StorePrice>  $own  by pack size id
     * @param  array<string, VendorPrice>  $vendors  by listing id
     */
    public function __construct(
        public array $own,
        public array $vendors,
    ) {}

    public function of(Offer $offer): StorePrice|VendorPrice|null
    {
        return $offer->listingId === null ? $this->own[$offer->packSizeId] ?? null : $this->vendors[$offer->listingId] ?? null;
    }
}

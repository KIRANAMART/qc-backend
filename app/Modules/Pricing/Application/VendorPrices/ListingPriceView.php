<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\VendorPrices;

use App\Modules\Catalog\Contracts\Listings\ListingSummary;
use App\Modules\Pricing\Domain\Models\MrpRequest;
use App\Modules\Pricing\Domain\Models\VendorPrice;

/** A listing of the vendor with its price. */
final readonly class ListingPriceView
{
    /** @param  array{thumb: string, card: string, full: string}|null  $picture */
    public function __construct(
        public ListingSummary $listing,
        public ?VendorPrice $row,
        public ?int $lowestPaise,
        public ?array $picture,
        public ?MrpRequest $request,
    ) {}
}

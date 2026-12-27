<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\History;

use App\Modules\Pricing\Domain\Enums\PriceSource;
use Illuminate\Support\Carbon;

final readonly class HistoryFilters
{
    /**
     * @param  'stores'|'vendors'  $of
     * @param  string|null  $words  name, SKU or barcode of a product
     */
    public function __construct(
        public string $of,
        public Carbon $from,
        public Carbon $until,
        public ?string $storeId = null,
        public ?string $cityId = null,
        public ?string $vendorId = null,
        public ?string $listingId = null,
        public ?string $packSizeId = null,
        public ?string $words = null,
        public ?PriceSource $source = null,
        public int $perPage = 50,
    ) {}
}

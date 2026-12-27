<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts\PackSizes;

final readonly class PackSizeSearch
{
    /**
     * @param  string|null  $words  parts of the brand, name or size, or the start of a SKU or barcode
     * @param  string|null  $categoryId  with everything below it
     * @param  bool  $activeOnly  only what is Active now
     */
    public function __construct(
        public ?string $words = null,
        public ?string $categoryId = null,
        public ?string $brandId = null,
        public bool $activeOnly = true,
    ) {}
}

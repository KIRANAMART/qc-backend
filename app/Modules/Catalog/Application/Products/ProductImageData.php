<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

final readonly class ProductImageData
{
    /**
     * @param  int|null  $packSizeIndex  place in the list of pack sizes, from 0; null = shown for all
     * @param  string|null  $altText  null = keep it, or make one from the product name
     */
    public function __construct(
        public string $imageId,
        public ?int $packSizeIndex,
        public ?string $altText,
    ) {}
}

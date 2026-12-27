<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

/** A product of the whole catalog that fits the words, sold at the customer's place or not. */
final readonly class ProductMatch
{
    /**
     * @param  int  $fit  0 = the whole name, 1 = start of the name, 2 = in the name, 3 = with the brand, 4 = with the category
     * @param  bool  $asTyped  false = only through another meaning (potato for aloo)
     */
    public function __construct(
        public string $productId,
        public string $categoryId,
        public string $name,
        public ?string $brand,
        public int $fit,
        public bool $asTyped,
    ) {}
}

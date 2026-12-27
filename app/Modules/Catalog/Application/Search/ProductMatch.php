<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

/** A product of the whole catalog that fits the words, sold at the customer's place or not. */
final readonly class ProductMatch
{
    /**
     * @param  list<string>  $names  the name in small letters without signs, in the parts between commas and brackets
     * @param  int  $fit  0 = the whole name, also "Banana" of "Banana, robusta", 1 = start of the name and in the category, 2 = in the name and
     *                    in the category, 3 = start of the name, 4 = in the name, 5 = with the brand, 6 = with the category only
     * @param  bool  $asTyped  false = only through another meaning (potato for aloo)
     */
    public function __construct(
        public string $productId,
        public string $categoryId,
        public array $names,
        public ?string $brand,
        public int $fit,
        public bool $asTyped,
    ) {}
}

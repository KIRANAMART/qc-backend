<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Search;

use App\Modules\Catalog\Application\Shop\ShopProduct;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Stores\Contracts\Serviceability\ShopPlace;

final readonly class Suggestions
{
    /**
     * @param  list<SuggestedWord>  $words
     * @param  list<ShopProduct>  $products  sold out ones last
     */
    public function __construct(
        public ShopPlace $place,
        /** Nothing starts with the typed letters; these are for the nearest words. */
        public bool $didYouMean,
        public array $words,
        public ?Category $category,
        public ?Category $parent,
        public array $products,
    ) {}
}

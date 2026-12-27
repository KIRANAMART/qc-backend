<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Application\Media\ImageSummary;
use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;

/** A product with everything the product page and the edit form show. */
final readonly class ProductView
{
    /**
     * @param  list<Category>  $path
     * @param  list<Attribute>  $asked  attributes the form asks in this category
     * @param  list<ProductGap>  $missing
     * @param  array<string, ImageSummary>  $images  by image id
     */
    public function __construct(
        public Product $product,
        public array $path,
        public array $asked,
        public bool $food,
        public bool $medicine,
        public array $missing,
        public ?HiddenReason $hiddenBecause,
        public array $images,
    ) {}
}

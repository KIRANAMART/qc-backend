<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Products;

use App\Modules\Catalog\Application\Media\ImageSummary;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Catalog\Domain\Models\ProductVariant;

final readonly class ProductListItem
{
    /**
     * @param  list<Category>  $path
     * @param  list<ProductGap>  $missing  drafts only
     * @param  ImageSummary|null  $image  the main image
     * @param  ProductVariant|null  $match  the pack size whose SKU or barcode was searched
     */
    public function __construct(
        public Product $product,
        public array $path,
        public array $missing,
        public ?HiddenReason $hiddenBecause,
        public ?ImageSummary $image,
        public ?ProductVariant $match,
    ) {}
}

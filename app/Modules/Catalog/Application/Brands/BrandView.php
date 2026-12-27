<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Brands;

use App\Modules\Catalog\Application\Media\ImageSummary;
use App\Modules\Catalog\Domain\Models\Brand;

final readonly class BrandView
{
    public function __construct(
        public Brand $brand,
        public int $products,
        public ?ImageSummary $image,
    ) {}
}

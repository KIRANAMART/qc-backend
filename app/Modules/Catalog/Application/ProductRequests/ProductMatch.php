<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Modules\Catalog\Application\Media\ImageSummary;
use App\Modules\Catalog\Domain\Enums\CatalogMatch;
use App\Modules\Catalog\Domain\Models\Product;

/** A catalog product that may be what the vendor asks for. */
final readonly class ProductMatch
{
    /** @param  list<array{request_size_id: string, pack_size_id: string, same: 'barcode'|'size'}>  $sizes  pack sizes that fit */
    public function __construct(
        public Product $product,
        public CatalogMatch $kind,
        public array $sizes,
        public ?ImageSummary $image,
    ) {}
}

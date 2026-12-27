<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Partners\Contracts\VendorShop;

/** A row of the approval queue. */
final readonly class ProductRequestRow
{
    /** @param  list<string>  $path  names from the main category down */
    public function __construct(
        public VendorProductRequest $request,
        public ?VendorShop $shop,
        /** The brand in our list; null = new to us, or no brand. */
        public ?Brand $brand,
        public array $path,
        /** Main photo, a link that ends after a few minutes. */
        public ?string $photoUrl,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Modules\Catalog\Domain\Models\Brand;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;
use App\Modules\Partners\Contracts\VendorShop;

/** A request with everything the review page and the approve form show. */
final readonly class ProductRequestView
{
    /**
     * @param  list<string>  $path  names from the main category down
     * @param  list<array{attribute_id: string, code: string, name: string, value: string|int, display: string}>  $answers
     * @param  array<string, string>  $photoUrls  photo id => link
     * @param  list<ProductMatch>  $matches  only while it waits
     */
    public function __construct(
        public VendorProductRequest $request,
        public VendorShop $shop,
        public int $sentByShop,
        public int $approvedOfShop,
        public ?Brand $brand,
        public array $path,
        public bool $food,
        public bool $medicine,
        public array $answers,
        public array $photoUrls,
        public array $matches,
        public int $listings,
    ) {}
}

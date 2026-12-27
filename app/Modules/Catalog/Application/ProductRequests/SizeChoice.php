<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

/** What staff picked for one size the vendor sent. */
final readonly class SizeChoice
{
    /** @param  string|null  $packSizeId  a pack size of the product; null = add it as a new one */
    public function __construct(
        public string $requestSizeId,
        public ?string $packSizeId,
    ) {}
}

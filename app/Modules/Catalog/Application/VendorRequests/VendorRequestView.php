<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use App\Modules\Catalog\Application\Listings\ListingRow;
use App\Modules\Catalog\Domain\Models\VendorProductRequest;

final readonly class VendorRequestView
{
    /**
     * @param  list<string>  $path  category names from the main category down
     * @param  list<array{attribute_id: string, code: string, name: string, value: string|int, display: string}>  $answers
     * @param  array<string, string>  $photoUrls  photo id => link
     * @param  list<ListingRow>  $listings  what the vendor sells of it now
     */
    public function __construct(
        public VendorProductRequest $request,
        public array $path,
        public bool $food,
        public bool $medicine,
        public array $answers,
        public array $photoUrls,
        public array $listings,
    ) {}
}

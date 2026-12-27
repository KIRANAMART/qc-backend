<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use App\Modules\Catalog\Domain\Models\VendorProductRequest;

final readonly class VendorRequestRow
{
    public function __construct(
        public VendorProductRequest $request,
        /** A link that ends after a few minutes. */
        public ?string $photoUrl,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use App\Modules\Catalog\Domain\Models\VendorProductRequest;

final readonly class SentRequest
{
    public function __construct(
        public VendorProductRequest $request,
        /** False = a double click: it was sent already. */
        public bool $new,
    ) {}
}

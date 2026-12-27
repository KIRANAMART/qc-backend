<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\VendorRequests;

use App\Modules\Catalog\Domain\Enums\ProductRequestStatus;

final readonly class VendorRequestFilters
{
    public function __construct(
        public ?ProductRequestStatus $status = null,
        public ?string $search = null,
        public int $perPage = 20,
    ) {}
}

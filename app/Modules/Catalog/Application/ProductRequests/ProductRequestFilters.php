<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\ProductRequests;

use App\Modules\Catalog\Domain\Enums\CatalogMatch;
use App\Modules\Catalog\Domain\Enums\ProductRequestStatus;

/** Tab, search and filters of the approval queue. */
final readonly class ProductRequestFilters
{
    public function __construct(
        /** Null = all, also withdrawn ones. */
        public ?ProductRequestStatus $status = null,
        public ?string $search = null,
        /** With everything below it. */
        public ?string $categoryId = null,
        public ?CatalogMatch $match = null,
        /** Null = oldest first for waiting ones, else newest first. */
        public ?bool $newestFirst = null,
        public int $perPage = 20,
    ) {}

    public function descending(): bool
    {
        return $this->newestFirst ?? $this->status !== ProductRequestStatus::Waiting;
    }
}

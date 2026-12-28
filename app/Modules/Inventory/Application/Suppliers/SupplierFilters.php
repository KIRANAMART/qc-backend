<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Suppliers;

final readonly class SupplierFilters
{
    /** @param  bool|null  $active  null = all */
    public function __construct(
        public ?string $words,
        public ?string $cityId,
        public ?bool $active,
        public int $perPage,
    ) {}
}

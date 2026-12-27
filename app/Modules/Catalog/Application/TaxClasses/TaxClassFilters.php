<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\TaxClasses;

/** Search, filter and sort of the tax classes list. */
final readonly class TaxClassFilters
{
    public const SORTS = ['name', 'hsn_code'];

    public function __construct(
        public ?string $search = null,
        public ?float $gstRate = null,
        public string $sort = 'name',
        public bool $descending = false,
        public int $perPage = 20,
    ) {}
}

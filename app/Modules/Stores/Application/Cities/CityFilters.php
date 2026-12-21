<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Cities;

use App\Modules\Stores\Domain\Enums\CityStatus;

/** Search, filter and sort of the cities list. */
final readonly class CityFilters
{
    public const SORTS = ['name', 'status', 'updated_at'];

    public function __construct(
        public ?string $search = null,
        public ?CityStatus $status = null,
        public string $sort = 'name',
        public bool $descending = false,
        public int $perPage = 20,
    ) {}
}

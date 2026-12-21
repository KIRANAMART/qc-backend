<?php

declare(strict_types=1);

namespace App\Modules\Stores\Application\Stores;

use App\Modules\Stores\Domain\Enums\StoreStatus;
use App\Modules\Stores\Domain\Enums\StoreType;

/** Search, filters and sort of the stores list. */
final readonly class StoreFilters
{
    public const SORTS = ['name', 'city', 'status'];

    public function __construct(
        public ?string $search = null,
        public ?string $cityId = null,
        public ?StoreType $type = null,
        public ?StoreStatus $status = null,
        public string $sort = 'name',
        public bool $descending = false,
        public int $perPage = 20,
    ) {}
}

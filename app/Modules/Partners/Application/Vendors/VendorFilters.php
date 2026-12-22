<?php

declare(strict_types=1);

namespace App\Modules\Partners\Application\Vendors;

use App\Modules\Partners\Domain\Enums\DeliveryMode;
use App\Modules\Partners\Domain\Enums\VendorStatus;

/** Search, filters and order of the vendors list. */
final readonly class VendorFilters
{
    public const SORTS = ['name', 'locations', 'joined'];

    public function __construct(
        public ?string $search = null,
        public ?string $cityId = null,
        public ?DeliveryMode $deliveryMode = null,
        public ?VendorStatus $status = null,
        /** @var 'name'|'locations'|'joined' */
        public string $sort = 'name',
        public bool $descending = false,
        public int $perPage = 20,
    ) {}
}

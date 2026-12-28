<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Ledger;

use App\Modules\Inventory\Application\Shared\Days;
use App\Modules\Inventory\Domain\Enums\MovementType;

final readonly class MovementFilters
{
    /** @param  list<MovementType>  $types  empty = all */
    public function __construct(
        public string $storeId,
        public Days $days,
        public ?string $packSizeId,
        public array $types,
        public ?string $words,
        public ?string $actorId,
        public int $perPage,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Counts;

use App\Modules\Inventory\Domain\Enums\CountLineFilter;

final readonly class CountLineFilters
{
    public function __construct(
        public ?CountLineFilter $show,
        public ?string $words,
        public int $perPage,
    ) {}
}

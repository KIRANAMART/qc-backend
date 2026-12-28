<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Receipts;

use App\Modules\Inventory\Application\Shared\Days;
use App\Modules\Inventory\Domain\Enums\ReceiptStatus;

final readonly class ReceiptFilters
{
    public function __construct(
        public ?string $storeId,
        public ?ReceiptStatus $status,
        public ?string $words,
        public Days $days,
        public int $perPage,
    ) {}
}

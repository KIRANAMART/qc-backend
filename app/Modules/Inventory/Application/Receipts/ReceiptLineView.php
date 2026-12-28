<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Receipts;

use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Catalog\Contracts\PackSizes\SupplyFacts;
use App\Modules\Inventory\Domain\Models\GoodsReceiptLine;

final readonly class ReceiptLineView
{
    /** @param  array{thumb: string, card: string, full: string}|null  $picture */
    public function __construct(
        public GoodsReceiptLine $line,
        public ?PackSize $packSize,
        public ?array $picture,
        public ?SupplyFacts $facts,
    ) {}
}

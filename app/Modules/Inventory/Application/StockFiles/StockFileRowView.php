<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\StockFiles;

use App\Modules\Inventory\Domain\Models\StockFileRow;

final readonly class StockFileRowView
{
    public function __construct(
        public StockFileRow $row,
        public ?string $product,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Files;

use App\Modules\Pricing\Domain\Models\PriceFileRow;

final readonly class PriceFileRowView
{
    public function __construct(
        public PriceFileRow $row,
        public ?string $product,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Stock;

use App\Modules\Inventory\Domain\PieceValue;

/** One stock item, with what the panel "Adjust stock" needs. */
final readonly class StockItemDetail
{
    public function __construct(
        public StockItemView $view,
        public ?PieceValue $value,
    ) {}
}

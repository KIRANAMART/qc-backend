<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain;

use App\Modules\Inventory\Domain\Enums\ValueBasis;

/** What one piece is worth: the buying cost, else the MRP. */
final readonly class PieceValue
{
    public function __construct(
        public int $paise,
        public ValueBasis $basis,
    ) {}
}

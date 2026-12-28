<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Receipts;

use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

final readonly class ReceiptView
{
    /** @param  int  $keptPieces  taken in, or counted so far */
    public function __construct(
        public GoodsReceipt $receipt,
        public DarkStoreSummary $store,
        public int $products,
        public int $countedProducts,
        public int $keptPieces,
        public int $refusedPieces,
    ) {}
}

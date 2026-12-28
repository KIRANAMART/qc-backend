<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Receipts;

use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;

/** A purchase order whose goods, or a part of them, still have to come. */
final readonly class ExpectedDelivery
{
    /** @param  GoodsReceipt|null  $receipt  somebody is counting already */
    public function __construct(
        public PurchaseOrder $order,
        public DarkStoreSummary $store,
        public int $products,
        public int $pieces,
        public ?GoodsReceipt $receipt,
    ) {}
}

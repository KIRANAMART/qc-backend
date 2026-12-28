<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Inventory\Application\Shared\Days;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderTab;

final readonly class OrderFilters
{
    /** @param  Days  $days  only for the tabs closed and all */
    public function __construct(
        public PurchaseOrderTab $tab,
        public ?string $storeId,
        public ?string $supplierId,
        public ?string $words,
        public Days $days,
        public int $perPage,
    ) {}
}

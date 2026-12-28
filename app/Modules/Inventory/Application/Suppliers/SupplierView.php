<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Suppliers;

use App\Modules\Inventory\Domain\Models\Supplier;
use App\Modules\Stores\Contracts\Cities\CitySummary;

final readonly class SupplierView
{
    /**
     * @param  list<CitySummary>  $cities
     * @param  int  $openOrders  sent, and not everything is here
     * @param  int  $boughtPaise  goods taken in within the last 90 days, with GST
     */
    public function __construct(
        public Supplier $supplier,
        public array $cities,
        public int $openOrders,
        public int $boughtPaise,
    ) {}
}

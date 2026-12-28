<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Suppliers;

use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderStatus;
use App\Modules\Inventory\Domain\Enums\ReceiptStatus;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Domain\Models\Supplier;
use App\Modules\Inventory\Domain\Models\SupplierCity;
use App\Modules\Stores\Contracts\Cities\FindsCities;

/** Cities, open orders and what we bought, only for the stores the staff member looks after. */
final class DescribeSuppliers
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly FindsCities $cities,
    ) {}

    /**
     * @param  list<Supplier>  $suppliers
     * @return list<SupplierView>
     */
    public function many(array $suppliers): array
    {
        $ids = array_map(fn (Supplier $supplier): string => $supplier->id, $suppliers);
        $stores = array_keys($this->stores->all());
        $cities = $this->cities->all();
        $delivers = SupplierCity::query()->whereIn('supplier_id', $ids)->get()->groupBy('supplier_id');
        $open = PurchaseOrder::query()->toBase()->whereIn('supplier_id', $ids)->whereIn('store_id', $stores)
            ->whereIn('status', [PurchaseOrderStatus::Sent->value, PurchaseOrderStatus::PartlyReceived->value])
            ->groupBy('supplier_id')->selectRaw('supplier_id, count(*) AS orders')->pluck('orders', 'supplier_id');
        $bought = GoodsReceipt::query()->toBase()->whereIn('supplier_id', $ids)->whereIn('store_id', $stores)->where('status', ReceiptStatus::Finished->value)
            ->where('ended_at', '>=', now()->subDays((int) config('inventory.suppliers.numbers_days')))
            ->groupBy('supplier_id')->selectRaw('supplier_id, sum(value_paise) AS paise')->pluck('paise', 'supplier_id');

        return array_map(fn (Supplier $supplier): SupplierView => new SupplierView($supplier,
            array_values(array_intersect_key($cities, array_flip(($delivers[$supplier->id] ?? collect())->pluck('city_id')->all()))),
            (int) ($open[$supplier->id] ?? 0), (int) ($bought[$supplier->id] ?? 0)), $suppliers);
    }
}

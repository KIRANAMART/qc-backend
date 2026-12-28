<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Catalog\Contracts\PackSizes\FindsSupplyFacts;
use App\Modules\Catalog\Contracts\PackSizes\PackSize;
use App\Modules\Catalog\Contracts\PackSizes\PackSizeSearch;
use App\Modules\Inventory\Application\LowStock\FindsPiecesOnOrder;
use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Application\Suppliers\SuppliersInScope;
use App\Modules\Inventory\Domain\Enums\SupplyGroup;
use App\Modules\Inventory\Domain\LineAmount;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\ReorderLevel;
use App\Modules\Pricing\Contracts\Costs\FindsBuyingCosts;

/** GET /admin/v1/inventory/purchase-orders/products: active products by name, or the ones picked on the low stock page. */
final class FindProductsToOrder
{
    private const FOUND = 20;

    public function __construct(
        private readonly StoresInScope $stores,
        private readonly SuppliersInScope $suppliers,
        private readonly FindsPackSizes $packSizes,
        private readonly FindsSupplyFacts $facts,
        private readonly FindsPiecesOnOrder $onOrder,
        private readonly FindsBuyingCosts $costs,
        private readonly FindLastPrices $lastPrices,
    ) {}

    /**
     * @param  list<string>  $packSizeIds  empty = search
     * @return list<ProductToOrder>
     */
    public function __invoke(string $storeId, string $supplierId, array $packSizeIds, ?string $words): array
    {
        $store = $this->stores->one($storeId);
        $supplier = $this->suppliers->one($supplierId);
        $ids = $packSizeIds !== [] ? $packSizeIds : array_slice($this->packSizes->search(new PackSizeSearch($words)), 0, self::FOUND);
        $packSizes = array_filter($this->packSizes->byIds($ids), fn (PackSize $packSize): bool => $packSize->active);
        $stock = StockItem::ours()->where('store_id', $store->id)->whereIn('pack_size_id', $ids)->get()->keyBy('pack_size_id');
        $onOrder = $this->onOrder->of([$store->id])[$store->id] ?? [];
        [$facts, $costs, $pictures] = [$this->facts->of($ids), $this->costs->of($store->id, $ids), $this->packSizes->pictures($ids)];
        [$here, $anywhere] = [($this->lastPrices)($ids, $supplier->id), ($this->lastPrices)($ids)];
        $products = [];
        foreach ($ids as $id) {
            if (! isset($packSizes[$id])) {
                continue;
            }
            $gst = $supplier->gstin === null ? 0.0 : (float) $facts[$id]->gstRate;
            $item = $stock->get($id);
            $products[] = new ProductToOrder($packSizes[$id], $pictures[$id] ?? null, $gst, $item, $onOrder[$id] ?? 0,
                ReorderLevel::suggestedOrder($item?->available() ?? 0, $item?->reorder_level, $onOrder[$id] ?? 0),
                isset($here[$id]) ? $here[$id]->paise : (isset($costs[$id]) ? LineAmount::withoutGst($costs[$id], (int) round($gst * 100)) : null),
                $anywhere[$id] ?? null, $facts[$id]->group !== SupplyGroup::Medicines->value || $supplier->sells(SupplyGroup::Medicines));
        }

        return $products;
    }
}

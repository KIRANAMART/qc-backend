<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Catalog\Contracts\PackSizes\FindsPackSizes;
use App\Modules\Catalog\Contracts\PackSizes\FindsSupplyFacts;
use App\Modules\Inventory\Domain\Enums\SupplyGroup;
use App\Modules\Inventory\Domain\LineAmount;
use App\Modules\Inventory\Domain\Models\Supplier;

/** The only place that says what may be on a purchase order and what a line costs. */
final class PlanLines
{
    public function __construct(
        private readonly FindsPackSizes $packSizes,
        private readonly FindsSupplyFacts $facts,
    ) {}

    /** @param  list<OrderLineInput>  $lines */
    public function __invoke(Supplier $supplier, array $lines): LinePlan
    {
        $ids = array_map(fn (OrderLineInput $line): string => $line->packSizeId, $lines);
        [$packSizes, $facts] = [$this->packSizes->byIds($ids), $this->facts->of($ids)];
        $rows = $problems = [];
        foreach ($lines as $i => $line) {
            $packSize = $packSizes[$line->packSizeId] ?? null;
            if ($packSize === null || ! $packSize->active) {
                $problems["lines.{$i}.pack_size_id"] = $packSize === null ? 'This product does not exist any more.' : "{$packSize->label()} is not active in the catalog.";

                continue;
            }
            $fact = $facts[$line->packSizeId];
            if ($fact->group === SupplyGroup::Medicines->value && ! $supplier->sells(SupplyGroup::Medicines)) {
                $problems["lines.{$i}.pack_size_id"] = "{$packSize->label()} is a medicine, and {$supplier->name} does not sell medicines.";
            }
            // A supplier without GSTIN can't charge GST.
            $gstBps = $supplier->gstin === null ? 0 : (int) round(($fact->gstRate ?? 0) * 100);
            if ($packSize->mrpPaise !== null && LineAmount::withGst($line->pricePaise, $gstBps) > $packSize->mrpPaise) {
                $problems["lines.{$i}.price_paise"] = "{$packSize->label()}: the price with GST is above the MRP.";
            }
            $goods = $line->pieces * $line->pricePaise;
            $rows[] = [
                'position' => $i + 1, 'pack_size_id' => $packSize->id, 'product_id' => $packSize->productId, 'product_name' => mb_substr($packSize->label(), 0, 300), 'sku' => $packSize->sku,
                'hsn_code' => $fact->hsnCode, 'pieces' => $line->pieces, 'price_paise' => $line->pricePaise, 'gst_bps' => $gstBps,
                'goods_paise' => $goods, 'gst_paise' => LineAmount::gst($goods, $gstBps),
            ];
        }

        return new LinePlan($rows, $problems);
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Receipts;

use App\Modules\Catalog\Contracts\PackSizes\FindsSupplyFacts;
use App\Modules\Identity\Contracts\CurrentStaffMember;
use App\Modules\Identity\Contracts\RecordAudit;
use App\Modules\Inventory\Application\Batches\OpenBatch;
use App\Modules\Inventory\Application\PurchaseOrders\LockOrder;
use App\Modules\Inventory\Application\Shared\PurchaseException;
use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Application\Stock\ChangeStock;
use App\Modules\Inventory\Application\Stock\LockStock;
use App\Modules\Inventory\Application\Stock\MovementSource;
use App\Modules\Inventory\Application\Stock\StockChange;
use App\Modules\Inventory\Domain\Enums\MovementType;
use App\Modules\Inventory\Domain\Enums\ReceiptStatus;
use App\Modules\Inventory\Domain\IndianDay;
use App\Modules\Inventory\Domain\LineAmount;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Domain\Models\GoodsReceiptLine;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Domain\Models\PurchaseOrderLine;
use App\Modules\Inventory\Domain\SellUntil;
use App\Modules\Pricing\Contracts\Costs\BoughtGoods;
use App\Modules\Pricing\Contracts\Costs\TakesInGoods;
use App\Modules\Stores\Contracts\Stores\DarkStoreSummary;
use Illuminate\Support\Facades\DB;

/**
 * POST .../goods-receipts/{goods_receipt}/finish. All in one transaction: batches, a line in the ledger for each batch, stock,
 * the order and the buying cost. It can't be undone; a mistake afterwards is an adjustment.
 *
 * Order of locks: order, receipt, stock items, prices.
 */
final class FinishReceipt
{
    public function __construct(
        private readonly LockOrder $orders,
        private readonly LockReceipt $receipts,
        private readonly StoresInScope $stores,
        private readonly FindsSupplyFacts $facts,
        private readonly LockStock $lock,
        private readonly OpenBatch $openBatch,
        private readonly ChangeStock $change,
        private readonly ReceiveOnOrder $receive,
        private readonly TakesInGoods $costs,
        private readonly CurrentStaffMember $staff,
        private readonly RecordAudit $audit,
    ) {}

    /** @param  bool|null  $restComesLater  only needed when pieces are missing */
    public function __invoke(GoodsReceipt $receipt, ?bool $restComesLater): GoodsReceipt
    {
        return DB::transaction(function () use ($receipt, $restComesLater): GoodsReceipt {
            $order = $this->orders->one($receipt->order_id);
            $receipt = $this->receipts->counting($receipt->id);
            $store = $this->stores->one($receipt->store_id);
            /** @var list<GoodsReceiptLine> $lines */
            $lines = array_values($receipt->lines()->with('orderLine')->get()->all());
            $this->check($receipt, $lines);
            $kept = array_values(array_filter($lines, fn (GoodsReceiptLine $line): bool => $line->kept() > 0));
            $missing = $this->missing($order, $kept);
            if ($missing > 0 && $restComesLater === null) {
                throw PurchaseException::askAboutRest($missing);
            }

            $this->store($receipt, $store, $kept);
            $receipt->update([
                'status' => ReceiptStatus::Finished, 'ended_at' => now(), 'ended_by_name' => $this->staff->name(), 'rest_comes_later' => $missing > 0 ? $restComesLater : null,
                'value_paise' => array_sum(array_map(fn (GoodsReceiptLine $line): int => $this->value($line->orderLine, $line->kept()), $kept)),
            ]);
            ($this->receive)($order, $receipt, $kept, $missing > 0 && $restComesLater === true);
            $this->audit->record('inventory', 'receipt.finished', 'goods_receipt', $receipt->id, ['status' => ReceiptStatus::Counting->value],
                ['status' => ReceiptStatus::Finished->value, 'number' => $receipt->displayNumber(), 'order' => $order->displayNumber(), 'invoice' => $receipt->invoice_number,
                    'pieces' => array_sum(array_map(fn (GoodsReceiptLine $line): int => $line->kept(), $kept)), 'value_paise' => $receipt->value_paise], cityId: $receipt->city_id, storeId: $receipt->store_id);
            // Last, because prices are locked last everywhere.
            ($this->costs)($store, array_map(fn (GoodsReceiptLine $line): BoughtGoods => new BoughtGoods($line->pack_size_id, $this->cost($line->orderLine), $this->lowestMrp($line)), $kept), $receipt->displayNumber());

            return $receipt;
        });
    }

    /** @param  list<GoodsReceiptLine>  $lines */
    private function check(GoodsReceipt $receipt, array $lines): void
    {
        $open = array_values(array_filter($lines, fn (GoodsReceiptLine $line): bool => $line->came === null));
        if ($open !== []) {
            throw PurchaseException::notAllCounted(array_map(fn (GoodsReceiptLine $line): string => $line->id, $open));
        }
        if ($receipt->invoice_number === null || $receipt->invoice_date === null) {
            throw PurchaseException::invoiceMissing();
        }
        if (array_all($lines, fn (GoodsReceiptLine $line): bool => $line->kept() === 0)) {
            throw PurchaseException::nothingCame();
        }
    }

    /** @param  list<GoodsReceiptLine>  $kept */
    private function missing(PurchaseOrder $order, array $kept): int
    {
        $now = [];
        foreach ($kept as $line) {
            $now[$line->order_line_id] = $line->kept();
        }

        return (int) $order->lines()->get()->sum(fn (PurchaseOrderLine $line): int => max(0, $line->missing() - ($now[$line->id] ?? 0)));
    }

    /** @param  list<GoodsReceiptLine>  $kept */
    private function store(GoodsReceipt $receipt, DarkStoreSummary $store, array $kept): void
    {
        $facts = $this->facts->of(array_map(fn (GoodsReceiptLine $line): string => $line->pack_size_id, $kept));
        $items = $this->lock->orOpen($store, array_column(array_map(fn (GoodsReceiptLine $line): array => [$line->pack_size_id, $line->product_id], $kept), 1, 0));
        $source = new MovementSource(MovementType::Receive, GoodsReceipt::REF, $receipt->id, $receipt->displayNumber(), $this->staff->id(), $this->staff->name());
        $changes = $late = [];
        foreach ($kept as $line) {
            $shelfLife = ($facts[$line->pack_size_id] ?? null)?->shelfLifeDays;
            foreach ($line->batches as $goods) {
                // Counted yesterday, finished today.
                if ($goods['expires_on'] !== null && SellUntil::of($goods['expires_on'], $shelfLife) < IndianDay::today()) {
                    $late[$line->id] = $line->id;

                    continue;
                }
                $batch = ($this->openBatch)($items[$line->pack_size_id], $goods, $receipt, $this->cost($line->orderLine), $shelfLife);
                $changes[] = StockChange::move($items[$line->pack_size_id], $goods['pieces'], $source, batchId: $batch->id);
            }
        }
        if ($late !== []) {
            throw PurchaseException::tooLateToSell(array_values($late));
        }
        ($this->change)($changes);
    }

    private function value(PurchaseOrderLine $line, int $pieces): int
    {
        return $pieces * $line->price_paise + LineAmount::gst($pieces * $line->price_paise, $line->gst_bps);
    }

    private function cost(PurchaseOrderLine $line): int
    {
        return LineAmount::withGst($line->price_paise, $line->gst_bps);
    }

    private function lowestMrp(GoodsReceiptLine $line): ?int
    {
        $mrps = array_filter(array_column($line->batches, 'mrp_paise'));

        return $mrps === [] ? null : min($mrps);
    }
}

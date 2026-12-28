<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Receipts;

use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderStatus;
use App\Modules\Inventory\Domain\Enums\ReceiptStatus;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Domain\Models\PurchaseOrderLine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/** GET /admin/v1/inventory/goods-receipts/expected: late ones and those of today first. */
final class ListExpectedDeliveries
{
    public function __construct(private readonly StoresInScope $stores) {}

    /** @return LengthAwarePaginator<int, ExpectedDelivery> */
    public function __invoke(?string $storeId, ?string $words, int $perPage): LengthAwarePaginator
    {
        $stores = $this->stores->oneOrAll($storeId);
        $page = PurchaseOrder::query()->with(['supplier', 'lines'])->whereIn('store_id', array_keys($stores))->whereIn('status', [PurchaseOrderStatus::Sent, PurchaseOrderStatus::PartlyReceived])
            ->when($words !== null, fn (Builder $query) => preg_match('/^PO-0*([0-9]{1,9})$/i', (string) $words, $number) === 1 ? $query->where('number', (int) $number[1])
                : $query->whereHas('supplier', fn (Builder $supplier) => $supplier->whereRaw('lower(name) like ?', ['%'.addcslashes(mb_strtolower((string) $words), '%_\\').'%'])))
            ->orderBy('expected_on')->orderBy('number')->paginate($perPage);
        $orders = array_values($page->items());
        $receipts = GoodsReceipt::query()->whereIn('order_id', array_map(fn (PurchaseOrder $order): string => $order->id, $orders))->where('status', ReceiptStatus::Counting)->get()->keyBy('order_id');

        return new LengthAwarePaginator(array_map(function (PurchaseOrder $order) use ($stores, $receipts): ExpectedDelivery {
            $missing = $order->lines->map(fn (PurchaseOrderLine $line): int => $line->missing())->filter();

            return new ExpectedDelivery($order, $stores[$order->store_id], $missing->count(), (int) $missing->sum(), $receipts->get($order->id));
        }, $orders), $page->total(), $page->perPage(), $page->currentPage());
    }
}

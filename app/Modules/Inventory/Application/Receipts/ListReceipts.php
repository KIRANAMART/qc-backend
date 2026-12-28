<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Receipts;

use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/** GET /admin/v1/inventory/goods-receipts: newest first. */
final class ListReceipts
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly DescribeReceipts $describe,
    ) {}

    /** @return LengthAwarePaginator<int, ReceiptView> */
    public function __invoke(ReceiptFilters $filters): LengthAwarePaginator
    {
        $page = GoodsReceipt::query()->whereIn('store_id', array_keys($this->stores->oneOrAll($filters->storeId)))
            ->where('created_at', '>=', $filters->days->from)->where('created_at', '<', $filters->days->until)
            ->when($filters->status !== null, fn (Builder $query) => $query->where('status', $filters->status))
            ->when($filters->words !== null, fn (Builder $query) => $this->search($query, (string) $filters->words))
            ->orderByDesc('number')->paginate($filters->perPage);

        return new LengthAwarePaginator($this->describe->many(array_values($page->items())), $page->total(), $page->perPage(), $page->currentPage());
    }

    /** @param  Builder<GoodsReceipt>  $query */
    private function search(Builder $query, string $words): void
    {
        if (preg_match('/^(GR|PO)-0*([0-9]{1,9})$/i', $words, $found) === 1) {
            strtoupper($found[1]) === 'GR' ? $query->where('number', (int) $found[2]) : $query->whereHas('order', fn (Builder $order) => $order->where('number', (int) $found[2]));

            return;
        }
        $like = '%'.addcslashes(mb_strtolower($words), '%_\\').'%';
        $query->where(fn (Builder $any) => $any->whereRaw('lower(invoice_number) like ?', [$like])->orWhereHas('supplier', fn (Builder $supplier) => $supplier->whereRaw('lower(name) like ?', [$like])));
    }
}

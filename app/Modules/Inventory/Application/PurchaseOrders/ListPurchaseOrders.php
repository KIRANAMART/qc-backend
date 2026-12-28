<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderStatus;
use App\Modules\Inventory\Domain\Enums\PurchaseOrderTab;
use App\Modules\Inventory\Domain\IndianDay;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/** GET /admin/v1/inventory/purchase-orders */
final class ListPurchaseOrders
{
    public function __construct(
        private readonly StoresInScope $stores,
        private readonly DescribeOrders $describe,
    ) {}

    public function __invoke(OrderFilters $filters): OrderPage
    {
        $found = PurchaseOrder::query()->whereIn('store_id', array_keys($this->stores->oneOrAll($filters->storeId)))
            ->when($filters->supplierId !== null, fn (Builder $query) => $query->where('supplier_id', $filters->supplierId))
            ->when($filters->words !== null, fn (Builder $query) => $this->search($query, (string) $filters->words));
        $tabs = $counts = [];
        foreach (PurchaseOrderTab::cases() as $tab) {
            $tabs[$tab->value] = $this->tab($found->clone(), $tab, $filters);
            $counts[$tab->value] = $tabs[$tab->value]->count();
        }
        $query = $tabs[$filters->tab->value];
        match ($filters->tab) {
            // Whoever waits longest comes first.
            PurchaseOrderTab::ToApprove => $query->orderBy('approval_asked_at'),
            PurchaseOrderTab::Late => $query->orderBy('expected_on'),
            default => $query->orderByDesc('number'),
        };
        $page = $query->paginate($filters->perPage);

        return new OrderPage(new LengthAwarePaginator($this->describe->many(array_values($page->items())), $page->total(), $page->perPage(), $page->currentPage()),
            ['open' => $counts['open'], 'to_approve' => $counts['to_approve'], 'late' => $counts['late'], 'closed' => $counts['closed'], 'all' => $counts['all']]);
    }

    /**
     * @param  Builder<PurchaseOrder>  $query
     * @return Builder<PurchaseOrder>
     */
    private function tab(Builder $query, PurchaseOrderTab $tab, OrderFilters $filters): Builder
    {
        $onTheWay = [PurchaseOrderStatus::Sent, PurchaseOrderStatus::PartlyReceived];

        return match ($tab) {
            PurchaseOrderTab::Open => $query->whereIn('status', [PurchaseOrderStatus::Draft, ...$onTheWay]),
            PurchaseOrderTab::ToApprove => $query->whereNotNull('approval_asked_at'),
            PurchaseOrderTab::Late => $query->whereIn('status', $onTheWay)->where('expected_on', '<', IndianDay::today()),
            PurchaseOrderTab::Closed => $query->whereIn('status', [PurchaseOrderStatus::Closed, PurchaseOrderStatus::Cancelled])->where('ended_at', '>=', $filters->days->from)->where('ended_at', '<', $filters->days->until),
            PurchaseOrderTab::All => $query->where('created_at', '>=', $filters->days->from)->where('created_at', '<', $filters->days->until),
        };
    }

    /** @param  Builder<PurchaseOrder>  $query */
    private function search(Builder $query, string $words): void
    {
        if (preg_match('/^PO-0*([0-9]{1,9})$/i', $words, $number) === 1) {
            $query->where('number', (int) $number[1]);

            return;
        }
        $like = '%'.addcslashes(mb_strtolower($words), '%_\\').'%';
        $query->where(fn (Builder $any) => $any->whereHas('supplier', fn (Builder $supplier) => $supplier->whereRaw('lower(name) like ?', [$like]))
            ->orWhereHas('lines', fn (Builder $line) => $line->whereRaw('lower(product_name) like ?', [$like])->orWhereRaw('lower(sku) like ?', [$like])));
    }
}

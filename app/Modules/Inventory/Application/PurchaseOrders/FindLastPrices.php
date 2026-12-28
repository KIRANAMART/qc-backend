<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\PurchaseOrders;

use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** From the orders that were sent, whatever store they were for. */
final class FindLastPrices
{
    /**
     * @param  list<string>  $packSizeIds
     * @param  string|null  $supplierId  null = of any supplier
     * @param  PurchaseOrder|null  $before  only orders sent before this one
     * @return array<string, LastPrice> pack size id => price
     */
    public function __invoke(array $packSizeIds, ?string $supplierId = null, ?PurchaseOrder $before = null): array
    {
        $rows = $packSizeIds === [] ? [] : DB::table('inventory.purchase_order_lines as l')->join('inventory.purchase_orders as o', 'o.id', '=', 'l.order_id')
            ->join('inventory.suppliers as s', 's.id', '=', 'o.supplier_id')
            ->whereIn('l.pack_size_id', $packSizeIds)->whereNotNull('o.sent_at')->where('o.status', '<>', 'cancelled')
            ->when($supplierId !== null, fn (Builder $query) => $query->where('o.supplier_id', $supplierId))
            ->when($before !== null, fn (Builder $query) => $query->where('o.id', '<>', $before?->id)->when($before?->sent_at !== null, fn (Builder $query) => $query->where('o.sent_at', '<', $before?->sent_at)))
            ->orderBy('l.pack_size_id')->orderByDesc('o.sent_at')->orderByDesc('o.id')
            ->selectRaw('DISTINCT ON (l.pack_size_id) l.pack_size_id, l.price_paise, o.supplier_id, s.name, o.sent_at')->get();
        $prices = [];
        foreach ($rows as $row) {
            $prices[$row->pack_size_id] = new LastPrice((int) $row->price_paise, $row->supplier_id, $row->name, Carbon::parse($row->sent_at)->timezone('Asia/Kolkata')->format('Y-m-d'));
        }

        return $prices;
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Suppliers;

use App\Modules\Inventory\Application\Shared\StoresInScope;
use App\Modules\Inventory\Domain\Models\Supplier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** GET /admin/v1/inventory/suppliers/{supplier} */
final class ShowSupplier
{
    private const PRODUCTS = 20;

    /** Read to find them and their price before. */
    private const LINES = 500;

    public function __construct(
        private readonly SuppliersInScope $suppliers,
        private readonly DescribeSuppliers $describe,
        private readonly StoresInScope $stores,
    ) {}

    public function __invoke(string $id): SupplierDetail
    {
        $supplier = $this->suppliers->one($id);
        $stores = array_keys($this->stores->all());
        $since = now()->subDays((int) config('inventory.suppliers.numbers_days'));
        $pieces = DB::table('inventory.purchase_order_lines as l')->join('inventory.purchase_orders as o', 'o.id', '=', 'l.order_id')
            ->where('o.supplier_id', $supplier->id)->whereIn('o.store_id', $stores)->where('o.status', 'closed')->where('o.ended_at', '>=', $since)
            ->selectRaw('coalesce(sum(l.pieces), 0) AS ordered, coalesce(sum(least(l.pieces, l.received_pieces)), 0) AS came')->first();
        $late = DB::table('inventory.goods_receipts as r')->join('inventory.purchase_orders as o', 'o.id', '=', 'r.order_id')
            ->where('r.supplier_id', $supplier->id)->whereIn('r.store_id', $stores)->where('r.status', 'finished')->where('r.ended_at', '>=', $since)
            ->whereRaw("(r.created_at AT TIME ZONE 'Asia/Kolkata')::date > o.expected_on")->count();
        $ordered = (int) ($pieces->ordered ?? 0);

        return new SupplierDetail($this->describe->many([$supplier])[0], $ordered === 0 ? null : intdiv((int) $pieces->came * 100, $ordered), $late, $this->products($supplier, $stores));
    }

    /**
     * @param  list<string>  $stores
     * @return list<array{pack_size_id: string, product: string, sku: string, price_paise: int, price_before_paise: int|null, bought_on: string}>
     */
    private function products(Supplier $supplier, array $stores): array
    {
        $lines = DB::table('inventory.purchase_order_lines as l')->join('inventory.purchase_orders as o', 'o.id', '=', 'l.order_id')
            ->where('o.supplier_id', $supplier->id)->whereIn('o.store_id', $stores)->where('l.received_pieces', '>', 0)
            ->orderByDesc('o.sent_at')->orderByDesc('o.id')->orderBy('l.position')->limit(self::LINES)
            ->get(['l.pack_size_id', 'l.product_name', 'l.sku', 'l.price_paise', 'o.sent_at']);
        $products = [];
        foreach ($lines as $line) {
            $id = $line->pack_size_id;
            if (isset($products[$id])) {
                $products[$id]['price_before_paise'] ??= (int) $line->price_paise;
            } elseif (count($products) < self::PRODUCTS) {
                $products[$id] = [
                    'pack_size_id' => $id, 'product' => $line->product_name, 'sku' => $line->sku, 'price_paise' => (int) $line->price_paise,
                    'price_before_paise' => null, 'bought_on' => Carbon::parse($line->sent_at)->timezone('Asia/Kolkata')->format('Y-m-d'),
                ];
            }
        }

        return array_values($products);
    }
}

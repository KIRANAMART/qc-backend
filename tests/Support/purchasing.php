<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Models\Attribute;
use App\Modules\Catalog\Domain\Models\ProductAnswer;
use App\Modules\Catalog\Domain\Models\ProductVariant;
use App\Modules\Catalog\Domain\Models\TaxClass;
use App\Modules\Inventory\Domain\IndianDay;
use App\Modules\Inventory\Domain\Models\StockBatch;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Stores\Domain\Models\City;
use App\Modules\Stores\Domain\Models\DarkStore;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/*
 * Helpers for suppliers, purchase orders, goods receipts and batches. Everything goes through the API, as the screens do it.
 */

require_once __DIR__.'/inventory.php';

const SUPPLIERS = '/admin/v1/inventory/suppliers';

const ORDERS_TO_SUPPLIERS = '/admin/v1/inventory/purchase-orders';

const RECEIPTS = '/admin/v1/inventory/goods-receipts';

const BATCHES = '/admin/v1/inventory/batches';

/** Made up, with a right check digit. */
const TEST_GSTIN = '29ABCDE1234F1ZW';

function supplierBody(array $fields = []): array
{
    return $fields + [
        'name' => 'Fresh Dairy Traders', 'legal_name' => 'Fresh Dairy Traders LLP', 'gstin' => TEST_GSTIN, 'sells' => ['food'], 'fssai_number' => '10012011000123',
        'fssai_until' => IndianDay::in(300), 'contact_name' => 'Meena Shah', 'phone' => '98450 12345', 'email' => 'orders@supplier.example', 'address' => '4 Market Road',
        'city_name' => 'Bengaluru', 'pincode' => '560001', 'payment_days' => 15, 'lead_days' => 2, 'min_order_paise' => null, 'city_ids' => [priceCity()->id],
    ];
}

/** Id of a new supplier that delivers in Bengaluru. */
function supplier(StockStaff $staff, array $fields = []): string
{
    return $staff->postJson(SUPPLIERS, supplierBody($fields))->assertCreated()->json('data.id');
}

/** A pack size with this shelf life. GST is 5%. */
function packToBuy(int $mrp = 10000, int $shelfLife = 180, string $name = 'Toned milk'): ProductVariant
{
    $size = packOf($mrp, ['tax_class_id' => TaxClass::factory()->create(['gst_rate' => 5])->id], $name);
    ProductAnswer::query()->create(['product_id' => $size->product_id, 'attribute_id' => Attribute::query()->where('code', 'shelf_life')->sole()->id, 'number' => $shelfLife]);

    return $size;
}

/** A thing without a best before date: soap. */
function packWithoutDate(int $mrp = 10000): ProductVariant
{
    return packOf($mrp, ['category_id' => shelf('Soap', 'grocery', false)->id, 'tax_class_id' => TaxClass::factory()->create(['gst_rate' => 18])->id], 'Soap');
}

function medicine(): ProductVariant
{
    return packOf(9000, ['category_id' => shelf('Fever', 'basic_medicines', false)->id], 'Paracetamol');
}

/** @param  list<array{0: ProductVariant, 1: int, 2?: int}>  $lines  pack size, pieces, price without GST (80 rupees) */
function orderBody(DarkStore $store, string $supplier, array $lines, array $fields = []): array
{
    return $fields + ['idempotency_key' => (string) Str::uuid(), 'store_id' => $store->id, 'supplier_id' => $supplier, 'lines' => array_map(
        fn (array $line): array => ['pack_size_id' => $line[0]->id, 'pieces' => $line[1], 'price_paise' => $line[2] ?? 8000], $lines)];
}

/** @return array<string, mixed> the order of a new draft */
function draftOrder(StockStaff $staff, DarkStore $store, string $supplier, array $lines, array $fields = []): array
{
    return $staff->postJson(ORDERS_TO_SUPPLIERS, orderBody($store, $supplier, $lines, $fields))->assertCreated()->json('data.order');
}

function sendOrder(StockStaff $staff, array $order, string $by = 'myself'): TestResponse
{
    return $staff->postJson(ORDERS_TO_SUPPLIERS."/{$order['id']}/send", ['version' => $order['version'], 'by' => $by]);
}

/** @return array<string, mixed> an order that was sent */
function sentOrder(StockStaff $staff, DarkStore $store, string $supplier, array $lines, array $fields = []): array
{
    return sendOrder($staff, draftOrder($staff, $store, $supplier, $lines, $fields))->assertOk()->json('data.order');
}

/** Starts a receipt of an order and gives its id. */
function startReceipt(StockStaff $staff, array $order): string
{
    return $staff->postJson(RECEIPTS, ['purchase_order_id' => $order['id']])->assertCreated()->json('data.receipt.id');
}

function typeInvoice(StockStaff $staff, string $receipt, string $number = 'INV-1', ?int $total = null): TestResponse
{
    return $staff->putJson(RECEIPTS."/{$receipt}/invoice", ['invoice_number' => $number, 'invoice_date' => IndianDay::today(), 'invoice_total_paise' => $total]);
}

/** A batch that ends in so many days. */
function batchOf(int $pieces, ?int $days = 150, ?string $number = null, ?int $mrp = null): array
{
    return ['pieces' => $pieces, 'batch_number' => $number, 'expires_on' => $days === null ? null : IndianDay::in($days), 'mrp_paise' => $mrp];
}

/** @param  list<array<string, mixed>>  $batches  all that came, unless $fields say more */
function countGoods(StockStaff $staff, string $receipt, ProductVariant $size, array $batches, array $fields = []): TestResponse
{
    $line = collect($staff->getJson(RECEIPTS."/{$receipt}")->assertOk()->json('data.lines'))->firstWhere('pack_size.id', $size->id)['id'];

    return $staff->putJson(RECEIPTS."/{$receipt}/lines/{$line}", $fields + ['came' => array_sum(array_column($batches, 'pieces')), 'batches' => $batches]);
}

function finishReceipt(StockStaff $staff, string $receipt, ?bool $restComesLater = null): TestResponse
{
    return $staff->postJson(RECEIPTS."/{$receipt}/finish", ['rest_comes_later' => $restComesLater]);
}

/** Orders, sends, counts and finishes: these batches are in the store now. */
function receive(StockStaff $staff, DarkStore $store, string $supplier, ProductVariant $size, array $batches, int $price = 8000): string
{
    $receipt = startReceipt($staff, sentOrder($staff, $store, $supplier, [[$size, array_sum(array_column($batches, 'pieces')), $price]]));
    countGoods($staff, $receipt, $size, $batches)->assertOk();
    typeInvoice($staff, $receipt, 'INV-'.uniqid())->assertOk();
    finishReceipt($staff, $receipt)->assertOk();

    return $receipt;
}

function itemOf(DarkStore $store, ProductVariant $size): StockItem
{
    return StockItem::ours()->where('store_id', $store->id)->where('pack_size_id', $size->id)->sole();
}

/** @return list<array{0: string|null, 1: int, 2: int}> number, pieces and blocked of batches with pieces, in packing order */
function batchesOf(StockItem $item): array
{
    return StockBatch::firstOut(StockBatch::query()->where('stock_item_id', $item->id)->where('pieces', '>', 0))->get()
        ->map(fn (StockBatch $batch): array => [$batch->batch_number, $batch->pieces, $batch->blocked])->values()->all();
}

function otherCity(): City
{
    return City::query()->where('code', 'MYS')->first() ?? City::factory()->live()->create(['name' => 'Mysuru', 'code' => 'MYS']);
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory;

use App\Modules\Catalog\Contracts\Listings\FindsListingStock;
use App\Modules\Catalog\Contracts\Listings\FollowsListings;
use App\Modules\Catalog\Contracts\PackSizes\FollowsPackSizes;
use App\Modules\Catalog\Contracts\StoreGoods\FindsStoreStock;
use App\Modules\Inventory\Application\Availability\CheckLines;
use App\Modules\Inventory\Application\Batches\PlanPicking;
use App\Modules\Inventory\Application\LowStock\FindsPiecesOnOrder;
use App\Modules\Inventory\Application\PurchaseOrders\DrawsPurchaseOrders;
use App\Modules\Inventory\Application\PurchaseOrders\EmailsPurchaseOrders;
use App\Modules\Inventory\Application\PurchaseOrders\FindPiecesOnOrder;
use App\Modules\Inventory\Application\Reservations\CommitReservation;
use App\Modules\Inventory\Application\Reservations\PackReservation;
use App\Modules\Inventory\Application\Reservations\ReleaseReservation;
use App\Modules\Inventory\Application\Reservations\ReserveForOrder;
use App\Modules\Inventory\Application\Stock\FindStoreStock;
use App\Modules\Inventory\Application\VendorStock\FindListingStock;
use App\Modules\Inventory\Application\VendorStock\FollowListings;
use App\Modules\Inventory\Contracts\Batches\PlansPicking;
use App\Modules\Inventory\Contracts\Stock\CheckAvailability;
use App\Modules\Inventory\Contracts\Stock\CommitStock;
use App\Modules\Inventory\Contracts\Stock\PackStock;
use App\Modules\Inventory\Contracts\Stock\ReleaseStock;
use App\Modules\Inventory\Contracts\Stock\ReserveStock;
use App\Modules\Inventory\Domain\Models\GoodsReceipt;
use App\Modules\Inventory\Domain\Models\PurchaseOrder;
use App\Modules\Inventory\Domain\Models\StockAdjustment;
use App\Modules\Inventory\Domain\Models\StockBatch;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\Models\StockMovement;
use App\Modules\Inventory\Infrastructure\Console\BlockExpiredCommand;
use App\Modules\Inventory\Infrastructure\Console\CheckLedgerCommand;
use App\Modules\Inventory\Infrastructure\Console\CleanUpAlertsCommand;
use App\Modules\Inventory\Infrastructure\Console\CleanUpStockFilesCommand;
use App\Modules\Inventory\Infrastructure\Console\ReleaseUnpaidCommand;
use App\Modules\Inventory\Infrastructure\Console\SendStockAlertsCommand;
use App\Modules\Inventory\Infrastructure\Jobs\FollowShelfLife;
use App\Modules\Inventory\Infrastructure\Notifications\EmailPurchaseOrders;
use App\Modules\Inventory\Infrastructure\Pdf\PurchaseOrderPdf;
use App\Support\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Route;

/**
 * Stock of our own stores: levels, the ledger, adjustments, counts and low stock (KAN-500, docs/stock.md), suppliers, purchase
 * orders, goods receipts and batches (KAN-501, docs/purchasing.md). Stock of vendors with their CSV files (KAN-502, docs/vendor-stock.md).
 * Pieces for orders, stock in the shop and "Notify me" (KAN-503, docs/availability.md).
 */
final class InventoryServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        // Instead of the stand-in of the catalog.
        $this->app->bind(FindsStoreStock::class, FindStoreStock::class);
        $this->app->bind(FindsListingStock::class, FindListingStock::class);
        $this->app->bind(FindsPiecesOnOrder::class, FindPiecesOnOrder::class);
        $this->app->bind(DrawsPurchaseOrders::class, PurchaseOrderPdf::class);
        $this->app->bind(EmailsPurchaseOrders::class, EmailPurchaseOrders::class);
        // For the cart and orders (docs/availability.md).
        $this->app->bind(CheckAvailability::class, CheckLines::class);
        $this->app->bind(ReserveStock::class, ReserveForOrder::class);
        $this->app->bind(CommitStock::class, CommitReservation::class);
        $this->app->bind(ReleaseStock::class, ReleaseReservation::class);
        $this->app->bind(PackStock::class, PackReservation::class);
        $this->app->bind(PlansPicking::class, PlanPicking::class);
        $this->app->tag([FollowShelfLife::class], FollowsPackSizes::class);
        $this->app->tag([FollowListings::class], FollowsListings::class);
    }

    public function boot(): void
    {
        parent::boot();

        $id = '[0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{26}';
        Route::pattern('stock_item', $id);
        Route::bind('stock_item', fn (string $value): StockItem => StockItem::ours()->findOrFail(strtolower($value)));
        Route::pattern('stock_movement', $id);
        Route::bind('stock_movement', fn (string $value): StockMovement => StockMovement::query()->whereNull('vendor_id')->findOrFail(strtolower($value)));
        Route::pattern('count_line', $id);
        // By id or by the number staff see: AD-000214, SC-000015.
        Route::pattern('stock_adjustment', "{$id}|[Aa][Dd]-[0-9]{1,9}");
        Route::bind('stock_adjustment', fn (string $value): StockAdjustment => StockAdjustment::query()->where(self::idOrNumber($value))->firstOrFail());
        Route::pattern('stock_count', "{$id}|[Ss][Cc]-[0-9]{1,9}");
        Route::bind('stock_count', fn (string $value): StockCount => StockCount::query()->where(self::idOrNumber($value))->firstOrFail());

        // PO-000046, GR-000037
        Route::pattern('purchase_order', "{$id}|[Pp][Oo]-[0-9]{1,9}");
        Route::bind('purchase_order', fn (string $value): PurchaseOrder => PurchaseOrder::query()->where(self::idOrNumber($value))->firstOrFail());
        Route::pattern('goods_receipt', "{$id}|[Gg][Rr]-[0-9]{1,9}");
        Route::bind('goods_receipt', fn (string $value): GoodsReceipt => GoodsReceipt::query()->where(self::idOrNumber($value))->firstOrFail());
        Route::pattern('receipt_line', $id);
        // Whose cities are looked at in Application\Suppliers\SuppliersInScope: a supplier can have several.
        Route::pattern('supplier', $id);
        Route::pattern('stock_batch', $id);
        Route::bind('stock_batch', fn (string $value): StockBatch => StockBatch::query()->whereIn('stock_item_id', StockItem::ours()->select('id'))->findOrFail(strtolower($value)));

        // Whose vendor it is, is looked at in Application\VendorStock and Application\StockFiles\OwnStockFiles.
        Route::pattern('listing', $id);
        Route::pattern('addition', $id);
        // Whose it is, is looked at in Application\Alerts\TurnOffAlert.
        Route::pattern('stock_alert', $id);
        // SF-000012
        Route::pattern('stock_file', "{$id}|[Ss][Ff]-[0-9]{1,9}");

        $this->commands([CheckLedgerCommand::class, CleanUpStockFilesCommand::class, BlockExpiredCommand::class,
            ReleaseUnpaidCommand::class, SendStockAlertsCommand::class, CleanUpAlertsCommand::class]);
    }

    protected function moduleName(): string
    {
        return 'Inventory';
    }

    /** @return array<string, string|int> */
    private static function idOrNumber(string $value): array
    {
        return strlen($value) === 26 ? ['id' => strtolower($value)] : ['number' => (int) substr($value, 3)];
    }
}

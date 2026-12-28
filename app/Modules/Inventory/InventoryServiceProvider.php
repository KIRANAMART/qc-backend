<?php

declare(strict_types=1);

namespace App\Modules\Inventory;

use App\Modules\Catalog\Contracts\StoreGoods\FindsStoreStock;
use App\Modules\Inventory\Application\LowStock\FindsPiecesOnOrder;
use App\Modules\Inventory\Application\LowStock\NothingOnOrderYet;
use App\Modules\Inventory\Application\Stock\FindStoreStock;
use App\Modules\Inventory\Domain\Models\StockAdjustment;
use App\Modules\Inventory\Domain\Models\StockCount;
use App\Modules\Inventory\Domain\Models\StockItem;
use App\Modules\Inventory\Domain\Models\StockMovement;
use App\Modules\Inventory\Infrastructure\Console\CheckLedgerCommand;
use App\Support\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Route;

/** Stock of our own stores: levels, the ledger, adjustments, counts and low stock (KAN-500, docs/stock.md). */
final class InventoryServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        // Instead of the stand-in of the catalog.
        $this->app->bind(FindsStoreStock::class, FindStoreStock::class);
        // Until purchase orders exist (KAN-501).
        $this->app->bind(FindsPiecesOnOrder::class, NothingOnOrderYet::class);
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

        $this->commands([CheckLedgerCommand::class]);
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

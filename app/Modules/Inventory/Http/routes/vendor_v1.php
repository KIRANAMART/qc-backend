<?php

declare(strict_types=1);

use App\Modules\Inventory\Http\Controllers\Vendor\Stock\AddVendorGoodsController;
use App\Modules\Inventory\Http\Controllers\Vendor\Stock\ListVendorLowStockController;
use App\Modules\Inventory\Http\Controllers\Vendor\Stock\ListVendorMovementsController;
use App\Modules\Inventory\Http\Controllers\Vendor\Stock\ListVendorReservedController;
use App\Modules\Inventory\Http\Controllers\Vendor\Stock\ListVendorStockController;
use App\Modules\Inventory\Http\Controllers\Vendor\Stock\MarkSoldOutController;
use App\Modules\Inventory\Http\Controllers\Vendor\Stock\SaveListingLevelsController;
use App\Modules\Inventory\Http\Controllers\Vendor\Stock\SaveVendorCountsController;
use App\Modules\Inventory\Http\Controllers\Vendor\Stock\SellAgainController;
use App\Modules\Inventory\Http\Controllers\Vendor\Stock\UndoVendorGoodsController;
use App\Modules\Inventory\Http\Controllers\Vendor\StockFiles\CancelStockFileController;
use App\Modules\Inventory\Http\Controllers\Vendor\StockFiles\CheckStockFileController;
use App\Modules\Inventory\Http\Controllers\Vendor\StockFiles\DownloadVendorStockController;
use App\Modules\Inventory\Http\Controllers\Vendor\StockFiles\ListStockFileRowsController;
use App\Modules\Inventory\Http\Controllers\Vendor\StockFiles\ListStockFilesController;
use App\Modules\Inventory\Http\Controllers\Vendor\StockFiles\OpenStockErrorsController;
use App\Modules\Inventory\Http\Controllers\Vendor\StockFiles\OpenStockFileController;
use App\Modules\Inventory\Http\Controllers\Vendor\StockFiles\ShowStockDownloadSizeController;
use App\Modules\Inventory\Http\Controllers\Vendor\StockFiles\ShowStockFileController;
use App\Modules\Inventory\Http\Controllers\Vendor\StockFiles\StartStockFileController;
use App\Modules\Inventory\Http\Controllers\Vendor\StockFiles\StartStockUploadController;
use Illuminate\Support\Facades\Route;

// The vendor's own stock (KAN-502)  ->  /vendor/v1/inventory/...   The vendor always comes from the token. Rules: docs/vendor-stock.md
Route::prefix('inventory')->name('inventory.')->middleware('auth:vendor')->group(function (): void {
    Route::middleware('vendor.permission:inventory.view')->group(function (): void {
        Route::get('stock', ListVendorStockController::class)->name('stock.index');
        Route::get('stock/download', DownloadVendorStockController::class)->name('stock.download');
        Route::get('stock/download-size', ShowStockDownloadSizeController::class)->name('stock.download-size');
        Route::get('stock/{listing}/reserved', ListVendorReservedController::class)->name('stock.reserved');
        Route::get('stock/{listing}/history', ListVendorMovementsController::class)->name('stock.history');
        Route::get('low-stock', ListVendorLowStockController::class)->name('low-stock.index');
        Route::get('stock-files', ListStockFilesController::class)->name('stock-files.index');
        Route::get('stock-files/{stock_file}', ShowStockFileController::class)->name('stock-files.show');
        Route::get('stock-files/{stock_file}/rows', ListStockFileRowsController::class)->name('stock-files.rows');
        Route::get('stock-files/{stock_file}/file', OpenStockFileController::class)->name('stock-files.file');
        Route::get('stock-files/{stock_file}/error-file', OpenStockErrorsController::class)->name('stock-files.error-file');
    });
    Route::middleware('vendor.permission:inventory.manage')->group(function (): void {
        Route::post('stock', SaveVendorCountsController::class)->name('stock.store');
        Route::put('stock/levels', SaveListingLevelsController::class)->name('stock.levels');
        Route::post('stock/{listing}/mark-sold-out', MarkSoldOutController::class)->name('stock.mark-sold-out');
        Route::post('stock/{listing}/sell-again', SellAgainController::class)->name('stock.sell-again');
        Route::post('stock/{listing}/add', AddVendorGoodsController::class)->name('stock.add');
        Route::post('additions/{addition}/undo', UndoVendorGoodsController::class)->name('additions.undo');
        Route::post('stock-files', StartStockUploadController::class)->name('stock-files.store');
        Route::post('stock-files/{stock_file}/check', CheckStockFileController::class)->name('stock-files.check');
        Route::post('stock-files/{stock_file}/start', StartStockFileController::class)->name('stock-files.start');
        Route::post('stock-files/{stock_file}/cancel', CancelStockFileController::class)->name('stock-files.cancel');
    });
});
